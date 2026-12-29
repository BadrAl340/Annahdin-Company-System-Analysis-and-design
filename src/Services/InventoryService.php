<?php
// src/Services/InventoryService.php - إدارة أرصدة المخزون والحركات والجرد (FR-085..097, NFR-017)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\MovementType;
use App\Domain\Security\UserPrincipal;
use App\Domain\StockStatus;
use App\Repositories\BatchRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\StockCountRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\WarehouseRepository;

class InventoryService
{
    private $inventory;
    private $movements;
    private $counts;
    private $warehouses;
    private $batches;
    private $audit;

    public function __construct()
    {
        $this->inventory = new InventoryRepository();
        $this->movements = new StockMovementRepository();
        $this->counts = new StockCountRepository();
        $this->warehouses = new WarehouseRepository();
        $this->batches = new BatchRepository();
        $this->audit = new AuditService();
    }

    public function balances(array $filter = []): array { return $this->inventory->balances($filter); }
    public function movements(array $filter = []): array { return $this->movements->listFiltered($filter); }
    public function listWarehouses(?string $branchId = null): array { return $this->warehouses->listAll($branchId); }
    public function firstWarehouseForBranch(string $branchId): ?array { return $this->warehouses->firstForBranch($branchId); }
    public function availableBatches(string $warehouseId, string $productId): array { return $this->inventory->availableBatches($warehouseId, $productId); }
    public function listCounts(?string $branchId = null): array { return $this->counts->listAll($branchId); }
    public function findCount(string $id): ?array { return $this->counts->findById($id); }
    public function countLines(string $id): array { return $this->counts->getLines($id); }

    public function receive(
        string $warehouseId,
        string $productId,
        string $batchId,
        float $qty,
        string $status,
        string $movementType,
        string $refDocType,
        string $refDocId,
        string $refDocNo,
        string $notes,
        string $userId
    ): string {
        if ($qty <= 0) {
            throw new DomainException('الكمية المستلمة يجب أن تكون أكبر من صفر.');
        }
        $row = $this->inventory->ensureRow(Uuid::v4(), $warehouseId, $productId, $batchId, $status);
        $this->inventory->adjustQuantity($row['inventory_id'], $qty);
        $this->movements->append([
            'movement_id' => Uuid::v4(),
            'inventory_id' => $row['inventory_id'],
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'batch_id' => $batchId,
            'movement_type' => $movementType,
            'quantity' => $qty,
            'ref_doc_type' => $refDocType,
            'ref_doc_id' => $refDocId,
            'ref_doc_no' => $refDocNo,
            'notes' => $notes,
            'performed_by' => $userId,
        ]);
        return $row['inventory_id'];
    }

    public function issue(
        string $warehouseId,
        string $productId,
        string $batchId,
        float $qty,
        string $movementType,
        string $refDocType,
        string $refDocId,
        string $refDocNo,
        string $notes,
        string $userId,
        bool $checkExpiry = true
    ): void {
        if ($qty <= 0) {
            throw new DomainException('الكمية المطلوب صرفها يجب أن تكون أكبر من صفر.');
        }
        // FR-097: منع صرف الأصناف من التشغيلات منتهية الصلاحية
        if ($checkExpiry) {
            $batch = $this->batches->findById($batchId);
            if ($batch && $batch['expiry_date'] <= date('Y-m-d')) {
                throw new DomainException("لا يمكن الصرف من التشغيلة ({$batch['batch_no']}) لأنها منتهية الصلاحية ({$batch['expiry_date']}) (FR-097).");
            }
        }
        // FR-094 / NFR-017: منع صرف كمية تتجاوز الرصيد المتاح
        $row = $this->inventory->findRow($warehouseId, $productId, $batchId, StockStatus::AVAILABLE);
        if (!$row || (float)$row['quantity'] < $qty) {
            $avail = $row ? (float)$row['quantity'] : 0;
            throw new DomainException("الرصيد المتاح غير كافٍ للصرف. المتاح: {$avail} والمطلوب: {$qty} (FR-094).");
        }

        $this->inventory->adjustQuantity($row['inventory_id'], -$qty);
        $this->movements->append([
            'movement_id' => Uuid::v4(),
            'inventory_id' => $row['inventory_id'],
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'batch_id' => $batchId,
            'movement_type' => $movementType,
            'quantity' => -$qty,
            'ref_doc_type' => $refDocType,
            'ref_doc_id' => $refDocId,
            'ref_doc_no' => $refDocNo,
            'notes' => $notes,
            'performed_by' => $userId,
        ]);
    }

    public function startCount(string $warehouseId, string $notes, UserPrincipal $actor): string
    {
        $rows = $this->inventory->balances(['warehouse_id' => $warehouseId, 'status' => StockStatus::AVAILABLE]);
        $countId = Uuid::v4();
        $countNo = Uuid::docNo('CNT');

        Database::beginTransaction();
        try {
            $this->counts->create([
                'count_id' => $countId,
                'count_no' => $countNo,
                'warehouse_id' => $warehouseId,
                'notes' => trim($notes),
                'created_by' => $actor->userId,
            ]);
            foreach ($rows as $r) {
                $this->counts->addLine([
                    'line_id' => Uuid::v4(),
                    'count_id' => $countId,
                    'inventory_id' => $r['inventory_id'],
                    'product_id' => $r['product_id'],
                    'batch_id' => $r['batch_id'],
                    'book_qty' => (float)$r['quantity'],
                    'actual_qty' => (float)$r['quantity'],
                    'difference' => 0.0,
                ]);
            }
            $this->audit->record($actor, 'STOCK_COUNT_STARTED', 'StockCount', $countId, $countNo);
            Database::commit();
            return $countId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function recordCountLines(string $countId, array $actuals): void
    {
        $lines = $this->counts->getLines($countId);
        foreach ($lines as $l) {
            if (!isset($actuals[$l['line_id']])) {
                continue;
            }
            $actual = max(0.0, (float)$actuals[$l['line_id']]);
            $diff = round($actual - (float)$l['book_qty'], 3);
            $this->counts->updateLineActual($l['line_id'], $actual, $diff);
        }
    }

    public function approveCount(string $countId, UserPrincipal $actor): void
    {
        $count = $this->counts->findById($countId);
        if (!$count || $count['status'] !== 'IN_PROGRESS') {
            throw new DomainException('الجرد غير موجود أو معتمد مسبقاً.');
        }
        $lines = $this->counts->getLines($countId);
        Database::beginTransaction();
        try {
            foreach ($lines as $l) {
                $diff = (float)$l['difference'];
                if (abs($diff) > 0.0001) {
                    $this->inventory->setQuantity($l['inventory_id'], (float)$l['actual_qty']);
                    $this->movements->append([
                        'movement_id' => Uuid::v4(),
                        'inventory_id' => $l['inventory_id'],
                        'warehouse_id' => $count['warehouse_id'],
                        'product_id' => $l['product_id'],
                        'batch_id' => $l['batch_id'],
                        'movement_type' => MovementType::COUNT_ADJUSTMENT,
                        'quantity' => $diff,
                        'ref_doc_type' => 'StockCount',
                        'ref_doc_id' => $countId,
                        'ref_doc_no' => $count['count_no'],
                        'notes' => 'تسوية فروقات جرد مخزني (FR-093)',
                        'performed_by' => $actor->userId,
                    ]);
                }
            }
            $this->counts->approve($countId, $actor->userId);
            $this->audit->record($actor, 'STOCK_COUNT_APPROVED', 'StockCount', $countId, $count['count_no']);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
