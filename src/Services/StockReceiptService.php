<?php
// src/Services/StockReceiptService.php - استلام البضاعة الواردة UC-08 (FR-098..108, BR-042..044)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\MovementType;
use App\Domain\Security\UserPrincipal;
use App\Domain\StockStatus;
use App\Repositories\BatchRepository;
use App\Repositories\StockReceiptRepository;
use App\Repositories\SupplierRepository;
use App\Repositories\SupplyRequestRepository;

class StockReceiptService
{
    private $receipts;
    private $suppliers;
    private $batches;
    private $inventoryService;
    private $damagedService;
    private $supplyRepo;
    private $audit;

    public function __construct()
    {
        $this->receipts = new StockReceiptRepository();
        $this->suppliers = new SupplierRepository();
        $this->batches = new BatchRepository();
        $this->inventoryService = new InventoryService();
        $this->damagedService = new DamagedStockService();
        $this->supplyRepo = new SupplyRequestRepository();
        $this->audit = new AuditService();
    }

    public function listAll(?string $branchId = null): array { return $this->receipts->listAll($branchId); }
    public function findById(string $id): ?array { return $this->receipts->findById($id); }
    public function getItems(string $id): array { return $this->receipts->getItems($id); }
    public function listSuppliers(): array { return $this->suppliers->listAll(); }

    public function createSupplier(array $d, UserPrincipal $actor): string
    {
        $id = Uuid::v4();
        $this->suppliers->create(['supplier_id' => $id, 'name' => trim($d['name']), 'phone' => trim($d['phone'] ?? ''), 'address' => trim($d['address'] ?? '')]);
        $this->audit->record($actor, 'SUPPLIER_CREATED', 'Supplier', $id, $d['name']);
        return $id;
    }

    public function create(array $d, UserPrincipal $actor): string
    {
        if (empty($d['warehouse_id']) || trim($d['source_doc_no'] ?? '') === '') {
            throw new DomainException('يرجى تحديد المخزن ورقم مستند التوريد/الإخراج المرفق (BR-042).');
        }
        $wmId = $actor->employeeId;
        if (!$wmId) {
            throw new DomainException('لا يوجد موظف مرتبط بحساب المستخدم.');
        }

        $id = Uuid::v4();
        $no = Uuid::docNo('REC');
        $this->receipts->create([
            'receipt_id' => $id,
            'receipt_no' => $no,
            'warehouse_id' => $d['warehouse_id'],
            'warehouse_manager_id' => $wmId,
            'source_type' => $d['source_type'] ?? 'SUPPLIER',
            'supplier_id' => !empty($d['supplier_id']) ? $d['supplier_id'] : null,
            'supply_request_id' => !empty($d['supply_request_id']) ? $d['supply_request_id'] : null,
            'source_doc_no' => trim($d['source_doc_no']),
            'notes' => trim($d['notes'] ?? ''),
        ]);
        $this->audit->record($actor, 'STOCK_RECEIPT_CREATED', 'StockReceipt', $id, $no, null, $d);
        return $id;
    }

    public function addItem(string $receiptId, array $d, UserPrincipal $actor): void
    {
        $rec = $this->receipts->findById($receiptId);
        if (!$rec || $rec['status'] !== 'DRAFT') {
            throw new DomainException('لا يمكن إضافة أصناف لمستند استلام معتمد.');
        }
        $docQty = (float)($d['document_qty'] ?? 0);
        $recQty = (float)($d['received_qty'] ?? 0);
        if ($docQty < 0 || $recQty < 0) {
            throw new DomainException('الكميات لا يمكن أن تكون سالبة.');
        }
        $batchNo = trim($d['batch_no'] ?? '');
        if (empty($d['product_id']) || $batchNo === '' || empty($d['expiry_date'])) {
            throw new DomainException('بيانات الصنف والتشغيلة وتاريخ الصلاحية مطلوبة.');
        }
        $prodDate = !empty($d['production_date']) ? $d['production_date'] : date('Y-m-d', strtotime('-30 days'));
        $batchId = $this->batches->findOrCreate($d['product_id'], $batchNo, $prodDate, $d['expiry_date'], Uuid::v4());
        $shortage = max(0.0, round($docQty - $recQty, 3));

        $this->receipts->addItem([
            'item_id' => Uuid::v4(),
            'receipt_id' => $receiptId,
            'product_id' => $d['product_id'],
            'batch_id' => $batchId,
            'document_qty' => $docQty,
            'received_qty' => $recQty,
            'shortage_qty' => $shortage,
            'goods_condition' => $d['goods_condition'] ?? 'GOOD',
            'notes' => trim($d['notes'] ?? ''),
        ]);
    }

    public function approve(string $receiptId, UserPrincipal $actor): void
    {
        // BR-043: تُثبّت الكمية المستلمة فعلياً فقط في المخزون
        $rec = $this->receipts->findById($receiptId);
        if (!$rec || $rec['status'] !== 'DRAFT') {
            throw new DomainException('مستند الاستلام غير موجود أو معتمد مسبقاً.');
        }
        $items = $this->receipts->getItems($receiptId);
        if (empty($items)) {
            throw new DomainException('أضف صنفاً واحداً على الأقل قبل اعتماد الاستلام.');
        }

        Database::beginTransaction();
        try {
            foreach ($items as $it) {
                $qty = (float)$it['received_qty'];
                if ($qty <= 0) {
                    continue;
                }
                if ($it['goods_condition'] === 'DAMAGED') {
                    // البضاعة التالفة عند الاستلام تُعزل مباشرة
                    $this->damagedService->register([
                        'warehouse_id' => $rec['warehouse_id'],
                        'product_id' => $it['product_id'],
                        'batch_id' => $it['batch_id'],
                        'quantity' => $qty,
                        'reason' => 'واردة تالفة ضمن مستند الاستلام ' . $rec['receipt_no'],
                        'source' => 'RECEIPT',
                    ], [], $actor, false);
                } else {
                    $status = $it['goods_condition'] === 'NON_CONFORMING' ? StockStatus::QUARANTINED : StockStatus::AVAILABLE;
                    $this->inventoryService->receive(
                        $rec['warehouse_id'],
                        $it['product_id'],
                        $it['batch_id'],
                        $qty,
                        $status,
                        MovementType::RECEIPT,
                        'StockReceipt',
                        $receiptId,
                        $rec['receipt_no'],
                        'استلام فعلي مطابق للمستند ' . $rec['source_doc_no'],
                        $actor->userId
                    );
                }
            }
            $this->receipts->approve($receiptId);

            // ربط البضاعة الواردة بطلب الإمداد إن وجد (FR-189)
            if (!empty($rec['supply_request_id'])) {
                $this->supplyRepo->updateStatus($rec['supply_request_id'], 'RECEIVED');
            }
            $this->audit->record($actor, 'STOCK_RECEIPT_APPROVED', 'StockReceipt', $receiptId, $rec['receipt_no'], ['status' => 'DRAFT'], ['status' => 'APPROVED']);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
