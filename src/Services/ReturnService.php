<?php
// src/Services/ReturnService.php - إدارة المرتجعات وفحصها وتسويتها مالياً UC-07 (FR-160..174, BR-049..056)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\MovementType;
use App\Domain\ReturnStatus;
use App\Domain\Security\UserPrincipal;
use App\Domain\StockStatus;
use App\Domain\TxType;
use App\Repositories\BatchRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\ReturnRepository;
use App\Repositories\ReturnSettlementRepository;

class ReturnService
{
    private $returns;
    private $settlements;
    private $invoices;
    private $batches;
    private $inventoryService;
    private $damagedService;
    private $accountService;
    private $bonusService;
    private $audit;

    public function __construct()
    {
        $this->returns = new ReturnRepository();
        $this->settlements = new ReturnSettlementRepository();
        $this->invoices = new InvoiceRepository();
        $this->batches = new BatchRepository();
        $this->inventoryService = new InventoryService();
        $this->damagedService = new DamagedStockService();
        $this->accountService = new AccountService();
        $this->bonusService = new BonusService();
        $this->audit = new AuditService();
    }

    public function listAll(?string $collectorId = null): array { return $this->returns->listAll($collectorId); }
    public function findById(string $id): ?array { return $this->returns->findById($id); }
    public function getItems(string $id): array { return $this->returns->getItems($id); }
    public function getSettlement(string $id): ?array { return $this->settlements->findByReturnId($id); }

    public function createRequest(array $d, UserPrincipal $actor): string
    {
        // FR-161 & BR-055/056: ربط المرتجع بالفاتورة الأصلية دون تعديلها أو حذفها
        $inv = $this->invoices->findById($d['invoice_id'] ?? '');
        if (!$inv) {
            throw new DomainException('الفاتورة الأصلية غير موجودة.');
        }
        $collectorId = $actor->employeeId ?: $inv['collector_id'];
        $items = $d['items'] ?? [];
        if (empty($items)) {
            throw new DomainException('يجب تحديد صنف واحد على الأقل للإرجاع.');
        }
        if (trim($d['reason'] ?? '') === '') {
            throw new DomainException('يجب توثيق سبب المرتجع.');
        }

        $returnId = Uuid::v4();
        $returnNo = Uuid::docNo('RET');

        Database::beginTransaction();
        try {
            $this->returns->create([
                'return_id' => $returnId,
                'return_no' => $returnNo,
                'invoice_id' => $inv['invoice_id'],
                'customer_id' => $inv['customer_id'],
                'collector_id' => $collectorId,
                'reason' => trim($d['reason']),
            ]);

            $invItems = $this->invoices->getItems($inv['invoice_id']);
            $invItemByProd = [];
            foreach ($invItems as $ii) {
                $invItemByProd[$ii['product_id']] = $ii;
            }

            $added = 0;
            foreach ($items as $row) {
                $retQty = (float)($row['returned_qty'] ?? 0);
                if ($retQty <= 0) {
                    continue;
                }
                $pid = $row['product_id'];
                $ii = $invItemByProd[$pid] ?? null;
                if (!$ii) {
                    continue;
                }
                // مراعاة نسبة الكمية المدفوعة إلى الإجمالي (المدفوع + المجاني) BR-052
                $totalInvQty = max(1, (int)$ii['paid_quantity'] + (int)$ii['free_quantity']);
                $paidPortion = round($retQty * ((int)$ii['paid_quantity'] / $totalInvQty), 3);
                $freePortion = round($retQty - $paidPortion, 3);

                $batchId = !empty($row['batch_id']) ? $row['batch_id'] : null;
                $batchNo = trim($row['batch_no'] ?? 'N/A');
                $expiry = $row['expiry_date'] ?? null;
                if ($batchId) {
                    $bRow = $this->batches->findById($batchId);
                    if ($bRow) {
                        $batchNo = $bRow['batch_no'];
                        $expiry = $bRow['expiry_date'];
                    }
                }

                $this->returns->addItem([
                    'return_item_id' => Uuid::v4(),
                    'return_id' => $returnId,
                    'product_id' => $pid,
                    'batch_id' => $batchId,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiry ?: null,
                    'returned_qty' => $retQty,
                    'paid_qty_portion' => $paidPortion,
                    'free_qty_portion' => $freePortion,
                ]);
                $added++;
            }

            if ($added === 0) {
                throw new DomainException('أدخل كمية مرتجعة أكبر من صفر لصنف واحد على الأقل.');
            }
            $this->audit->record($actor, 'RETURN_REQUESTED', 'Return', $returnId, $returnNo, null, ['invoice_no' => $inv['invoice_no']]);
            Database::commit();
            return $returnId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function handToWarehouse(string $returnId, UserPrincipal $actor): void
    {
        $ret = $this->returns->findById($returnId);
        if (!$ret || $ret['status'] !== ReturnStatus::REQUESTED) {
            throw new DomainException('لا يمكن تسليم المرتجع للمخزن في حالته الحالية.');
        }
        $this->returns->updateStatus($returnId, ReturnStatus::HANDED_TO_WAREHOUSE);
        $this->audit->record($actor, 'RETURN_HANDED_TO_WAREHOUSE', 'Return', $returnId, $ret['return_no']);
    }

    public function inspect(string $returnId, array $results, UserPrincipal $actor): void
    {
        // BR-049 & FR-169: لا يُضاف المرتجع للمخزون المتاح للبيع إلا بعد اعتماد نتيجة الفحص (RESTOCK)
        $ret = $this->returns->findById($returnId);
        if (!$ret || !in_array($ret['status'], [ReturnStatus::HANDED_TO_WAREHOUSE, ReturnStatus::UNDER_INSPECTION], true)) {
            throw new DomainException('يجب تسليم البضاعة المرتجعة للمخزن قبل فحصها.');
        }
        $items = $this->returns->getItems($returnId);
        $wh = $this->inventoryService->firstWarehouseForBranch($ret['branch_id']);
        if (!$wh) {
            throw new DomainException('لا يوجد مخزن مرتبط بهذا الفرع.');
        }
        $wmId = $actor->employeeId ?: $ret['collector_id'];

        Database::beginTransaction();
        try {
            $anyAccepted = false;
            foreach ($items as $it) {
                $r = $results[$it['return_item_id']] ?? ['result' => 'RESTOCK', 'accepted_qty' => $it['returned_qty'], 'reason' => ''];
                $result = $r['result'] ?? 'RESTOCK';
                $retQty = (float)$it['returned_qty'];
                $accQty = $result === 'RESTOCK' ? min($retQty, max(0.0, (float)($r['accepted_qty'] ?? $retQty))) : 0.0;
                $rejQty = max(0.0, round($retQty - $accQty, 3));

                $this->returns->updateItemInspection($it['return_item_id'], $result, $accQty, $rejQty, trim($r['reason'] ?? ''));

                if ($result === 'RESTOCK' && $accQty > 0 && !empty($it['batch_id'])) {
                    $anyAccepted = true;
                    $this->inventoryService->receive(
                        $wh['warehouse_id'],
                        $it['product_id'],
                        $it['batch_id'],
                        $accQty,
                        StockStatus::AVAILABLE,
                        MovementType::RETURN_IN,
                        'Return',
                        $returnId,
                        $ret['return_no'],
                        "مرتجع مقبول بعد الفحص من الفاتورة {$ret['invoice_no']}",
                        $actor->userId
                    );
                } elseif ($result === 'DAMAGED' && $retQty > 0 && !empty($it['batch_id'])) {
                    $this->damagedService->register([
                        'warehouse_id' => $wh['warehouse_id'],
                        'product_id' => $it['product_id'],
                        'batch_id' => $it['batch_id'],
                        'quantity' => $retQty,
                        'reason' => 'مرتجع تالف: ' . ($r['reason'] ?? $ret['reason']),
                        'source' => 'RETURN',
                    ], [], $actor, false);
                }
            }

            $newStatus = $anyAccepted ? ReturnStatus::INSPECTED : ReturnStatus::REJECTED;
            $this->returns->updateStatus($returnId, $newStatus, $wmId);
            $this->audit->record($actor, 'RETURN_INSPECTED', 'Return', $returnId, $ret['return_no'], ['status' => $ret['status']], ['status' => $newStatus]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function settle(string $returnId, string $method, string $notes, UserPrincipal $actor): void
    {
        // BR-052..056: احتساب قيمة المرتجع بالسعر المتفق عليه سابقاً مع مراعاة البضاعة الإضافية المجانية
        $ret = $this->returns->findById($returnId);
        if (!$ret || $ret['status'] !== ReturnStatus::INSPECTED) {
            throw new DomainException('التسوية المالية متاحة فقط للمرتجعات المقبولة بعد الفحص.');
        }
        if ($this->settlements->findByReturnId($returnId)) {
            throw new DomainException('تمت تسوية هذا المرتجع مسبقاً.');
        }

        $items = $this->returns->getItems($returnId);
        $invItems = $this->invoices->getItems($ret['invoice_id']);
        $priceMap = [];
        foreach ($invItems as $ii) {
            $priceMap[$ii['product_id']] = [
                'unit_price' => (float)$ii['unit_price'],
                'paid_qty' => (int)$ii['paid_quantity'],
                'free_qty' => (int)$ii['free_quantity'],
            ];
        }

        $paidValue = 0.0;
        $freeAdj = 0.0;
        $basisDetails = [];

        foreach ($items as $it) {
            if ($it['inspection'] !== 'RESTOCK' || (float)$it['accepted_qty'] <= 0) {
                continue;
            }
            $pm = $priceMap[$it['product_id']] ?? ['unit_price' => 0, 'paid_qty' => 1, 'free_qty' => 0];
            $totalOrig = max(1, $pm['paid_qty'] + $pm['free_qty']);
            $paidRatio = $pm['paid_qty'] / $totalOrig;
            $freeRatio = $pm['free_qty'] / $totalOrig;

            $accQty = (float)$it['accepted_qty'];
            $paidPart = $accQty * $paidRatio;
            $freePart = $accQty * $freeRatio;

            $linePaidVal = round($paidPart * $pm['unit_price'], 2);
            $lineFreeVal = round($freePart * $pm['unit_price'], 2);
            $paidValue += $linePaidVal;
            $freeAdj += $lineFreeVal;

            $basisDetails[] = "{$it['product_name']}: مقبول {$accQty} (مدفوع " . round($paidPart, 2) . " × {$pm['unit_price']} = {$linePaidVal}، مجاني معفى " . round($freePart, 2) . ")";
        }

        $totalValue = round($paidValue, 2);

        Database::beginTransaction();
        try {
            $this->settlements->create([
                'settlement_id' => Uuid::v4(),
                'return_id' => $returnId,
                'agreed_unit_price_basis' => implode(' | ', $basisDetails),
                'paid_qty_value' => $paidValue,
                'free_qty_adjustment' => $freeAdj,
                'total_value' => $totalValue,
                'method' => $method,
                'notes' => trim($notes),
                'approved_by' => $actor->userId,
            ]);

            if ($totalValue > 0 && $method === 'ACCOUNT_CREDIT') {
                $custAcc = $this->accountService->ensureAccount('CUSTOMER', $ret['customer_id']);
                $this->accountService->post(
                    $custAcc['account_id'],
                    TxType::RETURN_SETTLEMENT,
                    0.00,
                    $totalValue,
                    'Return',
                    $returnId,
                    $ret['return_no'],
                    "تسوية مرتجع {$ret['return_no']} (تخفيض رصيد العميل - دون تعديل الفاتورة {$ret['invoice_no']})",
                    $actor->userId
                );
            }

            // OPEN-20: تعديل استحقاق البونص للدكتور إن وُجد
            $this->bonusService->adjustForReturn($ret['invoice_id'], $totalValue, $ret['return_no'], $actor);

            $this->returns->updateStatus($returnId, ReturnStatus::SETTLED);
            $this->audit->record($actor, 'RETURN_SETTLED', 'Return', $returnId, $ret['return_no'], null, ['total_value' => $totalValue, 'method' => $method]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
