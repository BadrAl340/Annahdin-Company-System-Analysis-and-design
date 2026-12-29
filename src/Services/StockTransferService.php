<?php
// src/Services/StockTransferService.php - التحويل بين الفروع UC-10 (FR-198..206, BR-060..062)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\MovementType;
use App\Domain\Security\UserPrincipal;
use App\Domain\StockStatus;
use App\Domain\TransferStatus;
use App\Repositories\BatchRepository;
use App\Repositories\StockTransferRepository;

class StockTransferService
{
    private $repo;
    private $inventoryService;
    private $batches;
    private $notifications;
    private $audit;

    public function __construct()
    {
        $this->repo = new StockTransferRepository();
        $this->inventoryService = new InventoryService();
        $this->batches = new BatchRepository();
        $this->notifications = new NotificationService();
        $this->audit = new AuditService();
    }

    public function listAll(?string $branchId = null): array { return $this->repo->listAll($branchId); }
    public function findById(string $id): ?array { return $this->repo->findById($id); }
    public function getItems(string $id): array { return $this->repo->getItems($id); }

    public function request(array $d, UserPrincipal $actor): string
    {
        if (empty($d['from_branch_id']) || empty($d['to_branch_id']) || $d['from_branch_id'] === $d['to_branch_id']) {
            throw new DomainException('يجب اختيار فرعين مختلفين للتحويل.');
        }
        $items = $d['items'] ?? [];
        if (empty($items)) {
            throw new DomainException('أضف صنفاً واحداً على الأقل للتحويل.');
        }

        $id = Uuid::v4();
        $no = Uuid::docNo('TRF');

        Database::beginTransaction();
        try {
            $this->repo->create([
                'transfer_id' => $id,
                'transfer_no' => $no,
                'from_branch_id' => $d['from_branch_id'],
                'to_branch_id' => $d['to_branch_id'],
                'notes' => trim($d['notes'] ?? ''),
                'requested_by' => $actor->userId,
            ]);
            foreach ($items as $it) {
                $qty = (float)($it['sent_qty'] ?? 0);
                if (empty($it['product_id']) || $qty <= 0) {
                    continue;
                }
                $this->repo->addItem([
                    'item_id' => Uuid::v4(),
                    'transfer_id' => $id,
                    'product_id' => $it['product_id'],
                    'batch_id' => !empty($it['batch_id']) ? $it['batch_id'] : null,
                    'sent_qty' => $qty,
                    'notes' => trim($it['notes'] ?? ''),
                ]);
            }
            $this->notifications->notify(null, 'HQ', 'طلب تحويل بين الفروع', "طلب التحويل {$no} بانتظار موافقة الإدارة العامة.", "/transfers/{$id}", 'WARNING');
            $this->audit->record($actor, 'TRANSFER_REQUESTED', 'StockTransfer', $id, $no);
            Database::commit();
            return $id;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function hqApprove(string $transferId, string $approvalRef, UserPrincipal $actor): void
    {
        // BR-060 / FR-200: موافقة الإدارة العامة إلزامية قبل الإخراج
        $t = $this->repo->findById($transferId);
        if (!$t || $t['status'] !== TransferStatus::REQUESTED) {
            throw new DomainException('التحويل ليس في حالة طلب بانتظار الموافقة.');
        }
        $ref = trim($approvalRef) ?: ('HQ-APR-' . date('Ymd'));
        $this->repo->hqApprove($transferId, $ref, $actor->userId);
        $this->audit->record($actor, 'TRANSFER_HQ_APPROVED', 'StockTransfer', $transferId, $t['transfer_no'], ['status' => 'REQUESTED'], ['status' => 'HQ_APPROVED', 'ref' => $ref]);
    }

    public function issueFromSender(string $transferId, UserPrincipal $actor): void
    {
        // BR-061: يصدر الفرع المرسل مستند إخراج ويخصم من مخزونه
        $t = $this->repo->findById($transferId);
        if (!$t) {
            throw new DomainException('التحويل غير موجود.');
        }
        if ($t['status'] !== TransferStatus::HQ_APPROVED || empty($t['hq_approval_ref'])) {
            throw new DomainException('لا يمكن تنفيذ الإخراج قبل موافقة الإدارة العامة (BR-060 / FR-200).');
        }
        $wh = $this->inventoryService->firstWarehouseForBranch($t['from_branch_id']);
        if (!$wh) {
            throw new DomainException('لا يوجد مخزن للفرع المرسل.');
        }

        $items = $this->repo->getItems($transferId);
        $issueDocNo = Uuid::docNo('TOUT');

        Database::beginTransaction();
        try {
            foreach ($items as $it) {
                $batchId = $it['batch_id'];
                if (!$batchId) {
                    $avail = $this->inventoryService->availableBatches($wh['warehouse_id'], $it['product_id']);
                    if (empty($avail)) {
                        throw new DomainException("لا يوجد رصيد متاح للصنف {$it['product_name']} في مخزن الفرع المرسل.");
                    }
                    $batchId = $avail[0]['batch_id'];
                }
                $this->inventoryService->issue(
                    $wh['warehouse_id'],
                    $it['product_id'],
                    $batchId,
                    (float)$it['sent_qty'],
                    MovementType::TRANSFER_OUT,
                    'StockTransfer',
                    $transferId,
                    $issueDocNo,
                    "تحويل صادر بموجب {$t['transfer_no']}",
                    $actor->userId,
                    true
                );
            }
            $this->repo->markIssued($transferId, $issueDocNo);
            $this->audit->record($actor, 'TRANSFER_ISSUED', 'StockTransfer', $transferId, $t['transfer_no'], null, ['issue_doc_no' => $issueDocNo]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function receiveAtDestination(string $transferId, array $receivedData, UserPrincipal $actor): void
    {
        // BR-062 & FR-202..204: يصدر الفرع المستلم مستند إدخال ويسجل أي فروقات أو تلف
        $t = $this->repo->findById($transferId);
        if (!$t || !in_array($t['status'], [TransferStatus::ISSUED, TransferStatus::IN_TRANSIT], true)) {
            throw new DomainException('التحويل ليس قيد النقل حالياً.');
        }
        $wh = $this->inventoryService->firstWarehouseForBranch($t['to_branch_id']);
        if (!$wh) {
            throw new DomainException('لا يوجد مخزن للفرع المستلم.');
        }
        $items = $this->repo->getItems($transferId);
        $receiptDocNo = Uuid::docNo('TIN');
        $hasDiff = false;

        Database::beginTransaction();
        try {
            foreach ($items as $it) {
                $row = $receivedData[$it['item_id']] ?? ['received_qty' => $it['sent_qty'], 'damaged_qty' => 0, 'notes' => ''];
                $recQty = max(0.0, (float)($row['received_qty'] ?? 0));
                $dmgQty = max(0.0, (float)($row['damaged_qty'] ?? 0));
                $diff = round((float)$it['sent_qty'] - $recQty, 3);
                if (abs($diff) > 0.001 || $dmgQty > 0) {
                    $hasDiff = true;
                }
                $this->repo->updateItemReceived($it['item_id'], $recQty, $dmgQty, $diff, trim($row['notes'] ?? ''));

                $goodQty = max(0.0, $recQty - $dmgQty);
                $batchId = $it['batch_id'];
                if (!$batchId) {
                    $bList = $this->batches->forProduct($it['product_id']);
                    if (empty($bList)) {
                        $batchId = $this->batches->findOrCreate($it['product_id'], 'TRF-' . date('ym'), date('Y-m-d'), date('Y-m-d', strtotime('+365 days')), Uuid::v4());
                    } else {
                        $batchId = $bList[0]['batch_id'];
                    }
                }
                if ($goodQty > 0) {
                    $this->inventoryService->receive(
                        $wh['warehouse_id'],
                        $it['product_id'],
                        $batchId,
                        $goodQty,
                        StockStatus::AVAILABLE,
                        MovementType::TRANSFER_IN,
                        'StockTransfer',
                        $transferId,
                        $receiptDocNo,
                        "استلام تحويل وارد من {$t['from_branch_name']} ({$t['transfer_no']})",
                        $actor->userId
                    );
                }
            }
            $finalStatus = $hasDiff ? TransferStatus::RECEIVED_WITH_DIFFERENCES : TransferStatus::RECEIVED;
            $this->repo->markReceived($transferId, $receiptDocNo, $finalStatus);
            $this->audit->record($actor, 'TRANSFER_RECEIVED', 'StockTransfer', $transferId, $t['transfer_no'], null, ['receipt_doc_no' => $receiptDocNo, 'status' => $finalStatus]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
