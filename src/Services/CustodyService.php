<?php
// src/Services/CustodyService.php - عهدة المحصل ومتابعة مهلة اليومين وإثبات الاستلام UC-05 (FR-121..132, BR-025..030)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\CustodyStatus;
use App\Domain\InvoiceStatus;
use App\Domain\MovementType;
use App\Domain\OrderStatus;
use App\Domain\Security\UserPrincipal;
use App\Domain\StockStatus;
use App\Repositories\CollectorCustodyRepository;
use App\Repositories\DeliveryProofRepository;
use App\Repositories\InvoiceRepository;

class CustodyService
{
    private $custodies;
    private $proofs;
    private $invoices;
    private $orderService;
    private $inventoryService;
    private $notifications;
    private $audit;

    public function __construct()
    {
        $this->custodies = new CollectorCustodyRepository();
        $this->proofs = new DeliveryProofRepository();
        $this->invoices = new InvoiceRepository();
        $this->orderService = new OrderService();
        $this->inventoryService = new InventoryService();
        $this->notifications = new NotificationService();
        $this->audit = new AuditService();
    }

    public function listFiltered(array $filter = []): array { return $this->custodies->listFiltered($filter); }
    public function findById(string $id): ?array { return $this->custodies->findById($id); }
    public function getLines(string $id): array { return $this->custodies->getLines($id); }
    public function getProofs(string $id): array { return $this->proofs->forCustody($id); }

    public function notifyOverdue(): void
    {
        $overdue = $this->custodies->listFiltered(['overdue_only' => true]);
        foreach ($overdue as $c) {
            $this->notifications->notify(
                null,
                'COL',
                'تجاوز مهلة اليومين لإثبات الاستلام',
                "الفاتورة {$c['invoice_no']} (عهدة {$c['custody_no']}) تجاوزت مهلة إثبات الاستلام ({$c['proof_deadline']}). يجب إعادة البضاعة كاملة للمخازن.",
                "/custody/{$c['custody_id']}",
                'DANGER'
            );
        }
    }

    public function recordDelivery(string $custodyId, array $d, ?string $attachmentPath, UserPrincipal $actor): void
    {
        $c = $this->custodies->findById($custodyId);
        if (!$c) {
            throw new DomainException('سجل العهدة غير موجود.');
        }
        if (in_array($c['status'], [CustodyStatus::CLOSED, CustodyStatus::RETURNED_TO_STORE], true)) {
            throw new DomainException('لا يمكن تسجيل إثبات استلام لعهدة مغلقة أو معادة للمخزن.');
        }
        $now = date('Y-m-d H:i:s');
        $deliveredAt = !empty($d['delivered_at']) ? $d['delivered_at'] : $now;
        $isLate = $deliveredAt > $c['proof_deadline'];

        Database::beginTransaction();
        try {
            $this->proofs->create([
                'proof_id' => Uuid::v4(),
                'custody_id' => $custodyId,
                'delivered_at' => $deliveredAt,
                'proof_type' => $d['proof_type'] ?? 'SIGNED_INVOICE_IMAGE',
                'attachment_path' => $attachmentPath,
                'signer_name' => trim($d['signer_name'] ?? ''),
                'notes' => trim($d['notes'] ?? ''),
                'is_late' => $isLate,
                'submitted_by' => $actor->userId,
            ]);

            $lines = $this->custodies->getLines($custodyId);
            foreach ($lines as $l) {
                $out = max(0.0, (float)$l['issued_qty'] - (float)$l['delivered_qty'] - (float)$l['returned_qty']);
                if ($out > 0) {
                    $this->custodies->updateLineDelivered($l['line_id'], $out);
                }
            }

            $this->custodies->updateStatus($custodyId, CustodyStatus::PROOF_CONFIRMED, false);
            $this->invoices->updateStatus($c['invoice_id'], InvoiceStatus::PROOF_CONFIRMED);
            $inv = $this->invoices->findById($c['invoice_id']);
            if ($inv) {
                $this->orderService->markStatus($inv['order_id'], OrderStatus::DELIVERED, "تأكيد استلام العميل بموجب العهدة {$c['custody_no']}", $actor->userId);
            }

            $this->audit->record($actor, 'DELIVERY_PROOF_RECORDED', 'CollectorCustody', $custodyId, $c['custody_no'], ['status' => $c['status']], ['status' => 'PROOF_CONFIRMED', 'is_late' => $isLate]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function returnAllToStore(string $custodyId, array $returnedMap, UserPrincipal $actor): void
    {
        // BR-029/030: إعادة كامل البضاعة ومطابقتها عند عدم تقديم إثبات الاستلام
        $c = $this->custodies->findById($custodyId);
        if (!$c) {
            throw new DomainException('سجل العهدة غير موجود.');
        }
        $lines = $this->custodies->getLines($custodyId);

        Database::beginTransaction();
        try {
            foreach ($lines as $l) {
                $out = max(0.0, (float)$l['issued_qty'] - (float)$l['delivered_qty'] - (float)$l['returned_qty']);
                $retQty = isset($returnedMap[$l['line_id']]) ? (float)$returnedMap[$l['line_id']] : $out;
                if ($retQty <= 0) {
                    continue;
                }
                if ($retQty > $out + 0.001) {
                    throw new DomainException("الكمية المعادة أكبر من الرصيد المتبقي في عهدة المحصل للصنف {$l['product_name']}.");
                }
                $this->custodies->updateLineReturned($l['line_id'], $retQty);
                $this->inventoryService->receive(
                    $c['warehouse_id'],
                    $l['product_id'],
                    $l['batch_id'],
                    $retQty,
                    StockStatus::AVAILABLE,
                    MovementType::RETURN_IN,
                    'CollectorCustody',
                    $custodyId,
                    $c['custody_no'],
                    "إعادة بضاعة غير مثبت تسليمها من عهدة {$c['custody_no']}",
                    $actor->userId
                );
            }
            $this->custodies->updateStatus($custodyId, CustodyStatus::RETURNED_TO_STORE, true);
            $this->invoices->updateStatus($c['invoice_id'], InvoiceStatus::GOODS_RETURNED);
            $this->audit->record($actor, 'CUSTODY_RETURNED_TO_STORE', 'CollectorCustody', $custodyId, $c['custody_no']);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function close(string $custodyId, UserPrincipal $actor): void
    {
        $c = $this->custodies->findById($custodyId);
        if (!$c) {
            throw new DomainException('سجل العهدة غير موجود.');
        }
        $lines = $this->custodies->getLines($custodyId);
        foreach ($lines as $l) {
            $out = round((float)$l['issued_qty'] - (float)$l['delivered_qty'] - (float)$l['returned_qty'], 3);
            if ($out > 0.001) {
                throw new DomainException('لا يمكن إغلاق العهدة قبل تسوية كامل الكميات (المسلمة + المعادة = المصروفة) (BR-026).');
            }
        }
        $this->custodies->updateStatus($custodyId, CustodyStatus::CLOSED, true);
        $this->audit->record($actor, 'CUSTODY_CLOSED', 'CollectorCustody', $custodyId, $c['custody_no']);
    }
}
