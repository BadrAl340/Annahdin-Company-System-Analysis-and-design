<?php
// src/Services/StockIssueService.php - تجهيز الطلبات وصرف البضاعة UC-04 (FEFO/FIFO, فتح العهدة, قيد حساب المحصل)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Entities\CollectorCustody;
use App\Domain\InvoiceStatus;
use App\Domain\MovementType;
use App\Domain\OrderStatus;
use App\Domain\Security\UserPrincipal;
use App\Domain\Services\BatchAllocatorHelper;
use App\Domain\TxType;
use App\Repositories\CollectorCustodyRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\StockIssueRepository;

class StockIssueService
{
    private $issues;
    private $invoices;
    private $custodies;
    private $inventoryService;
    private $accountService;
    private $orderService;
    private $settings;
    private $audit;
    private $notifications;

    public function __construct()
    {
        $this->issues = new StockIssueRepository();
        $this->invoices = new InvoiceRepository();
        $this->custodies = new CollectorCustodyRepository();
        $this->inventoryService = new InventoryService();
        $this->accountService = new AccountService();
        $this->orderService = new OrderService();
        $this->settings = new SettingsService();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    public function pendingInvoices(?string $branchId = null): array { return $this->issues->pendingInvoices($branchId); }
    public function listAll(?string $branchId = null): array { return $this->issues->listAll($branchId); }
    public function findById(string $id): ?array { return $this->issues->findById($id); }
    public function getItems(string $id): array { return $this->issues->getItems($id); }

    /**
     * يقترح التشغيلات المناسبة لكل صنف في الفاتورة (مدفوعة + مجانية 30%) وفق استراتيجية FEFO/FIFO مع استبعاد المنتهية الصلاحية
     */
    public function proposeForInvoice(string $invoiceId, string $warehouseId): array
    {
        $items = $this->invoices->getItems($invoiceId);
        $strategyMode = (string)$this->settings->get('batch_strategy', 'FEFO');
        $strategy = BatchAllocatorHelper::makeStrategy($strategyMode);
        $today = date('Y-m-d');

        $proposals = [];
        foreach ($items as $it) {
            $paidQty = (int)$it['paid_quantity'];
            $freeQty = (int)$it['free_quantity'];
            $totalNeeded = $paidQty + $freeQty;
            $availBatches = $this->inventoryService->availableBatches($warehouseId, $it['product_id']);
            $selected = $strategy->selectBatches($availBatches, $totalNeeded, $today);

            $allocatedSum = 0.0;
            foreach ($selected as $s) {
                $allocatedSum += (float)$s['allocated_qty'];
            }

            $proposals[] = [
                'product_id' => $it['product_id'],
                'product_code' => $it['product_code'],
                'product_name' => $it['product_name'],
                'paid_qty' => $paidQty,
                'free_qty' => $freeQty,
                'total_needed' => $totalNeeded,
                'strategy' => $strategy->name(),
                'selected_batches' => $selected,
                'shortage' => max(0.0, $totalNeeded - $allocatedSum),
            ];
        }
        return ['strategy' => $strategy->name(), 'items' => $proposals];
    }

    public function prepareAndConfirm(string $invoiceId, string $warehouseId, array $rows, string $notes, UserPrincipal $actor): string
    {
        $inv = $this->invoices->findById($invoiceId);
        if (!$inv) {
            throw new DomainException('الفاتورة غير موجودة.');
        }
        if ($this->issues->findByInvoiceId($invoiceId)) {
            throw new DomainException('تم تجهيز وصرف هذه الفاتورة مسبقاً.');
        }
        $wmId = $actor->employeeId ?: $inv['collector_id'];
        $strategyUsed = (string)$this->settings->get('batch_strategy', 'FEFO');
        $deadlineDays = (int)$this->settings->get('custody_deadline_days', 2);
        $deadlineMode = (string)$this->settings->get('custody_deadline_mode', 'CALENDAR');

        $issueId = Uuid::v4();
        $issueNo = Uuid::docNo('ISS');
        $custodyId = Uuid::v4();
        $custodyNo = Uuid::docNo('CUS');
        $now = date('Y-m-d H:i:s');
        $deadline = CollectorCustody::computeDeadline($now, $deadlineDays, $deadlineMode);

        Database::beginTransaction();
        try {
            $this->issues->create([
                'issue_id' => $issueId,
                'issue_no' => $issueNo,
                'invoice_id' => $invoiceId,
                'warehouse_id' => $warehouseId,
                'warehouse_manager_id' => $wmId,
                'collector_id' => $inv['collector_id'],
                'strategy_used' => $strategyUsed,
                'notes' => trim($notes),
            ]);

            $custodyLines = [];
            foreach ($rows as $row) {
                $qty = (float)($row['prepared_qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                // خصم المخزون (يشمل الكمية المدفوعة والمجانية معاً BR-022) + فحص الصلاحية والرصيد (FR-094/097)
                $this->inventoryService->issue(
                    $warehouseId,
                    $row['product_id'],
                    $row['batch_id'],
                    $qty,
                    MovementType::ISSUE,
                    'StockIssue',
                    $issueId,
                    $issueNo,
                    "صرف فاتورة {$inv['invoice_no']} للمحصّل",
                    $actor->userId,
                    true
                );

                $this->issues->addItem([
                    'item_id' => Uuid::v4(),
                    'issue_id' => $issueId,
                    'product_id' => $row['product_id'],
                    'batch_id' => $row['batch_id'],
                    'requested_qty' => (float)($row['requested_qty'] ?? $qty),
                    'free_qty' => (float)($row['free_qty'] ?? 0),
                    'prepared_qty' => $qty,
                    'shortage_note' => trim($row['shortage_note'] ?? ''),
                ]);
                $custodyLines[] = ['product_id' => $row['product_id'], 'batch_id' => $row['batch_id'], 'qty' => $qty];
            }

            if (empty($custodyLines)) {
                throw new DomainException('يجب تحديد كمية واحدة على الأقل للصرف.');
            }

            $this->issues->confirm($issueId, $now);

            // BR-025/026/028: فتح سجل عهدة المحصل فوراً وحساب مهلة اليومين من لحظة الخروج
            $this->custodies->create([
                'custody_id' => $custodyId,
                'custody_no' => $custodyNo,
                'issue_id' => $issueId,
                'invoice_id' => $invoiceId,
                'collector_id' => $inv['collector_id'],
                'issued_at' => $now,
                'proof_deadline' => $deadline,
            ]);
            foreach ($custodyLines as $cl) {
                $this->custodies->addLine([
                    'line_id' => Uuid::v4(),
                    'custody_id' => $custodyId,
                    'product_id' => $cl['product_id'],
                    'batch_id' => $cl['batch_id'],
                    'issued_qty' => $cl['qty'],
                ]);
            }

            // BR-034: قيد قيمة البضاعة المسلمة في حساب المحصّل (مدين)
            $colAcc = $this->accountService->ensureAccount('COLLECTOR', $inv['collector_id']);
            $this->accountService->post(
                $colAcc['account_id'],
                TxType::CUSTODY_ISSUE,
                (float)$inv['total_amount'],
                0.00,
                'CollectorCustody',
                $custodyId,
                $custodyNo,
                "عهدة بضاعة مصروفة بموجب الفاتورة {$inv['invoice_no']}",
                $actor->userId,
                $colAcc['account_id']
            );

            // تحديث حالة الفاتورة والطلبية
            $this->invoices->updateStatus($invoiceId, InvoiceStatus::AWAITING_PROOF);
            $this->orderService->markStatus($inv['order_id'], OrderStatus::IN_PREPARATION, "صرف البضاعة وتسليمها للمحصل بموجب {$issueNo}", $actor->userId);

            $this->audit->record($actor, 'STOCK_ISSUE_CONFIRMED', 'StockIssue', $issueId, $issueNo, null, ['invoice_no' => $inv['invoice_no'], 'custody_no' => $custodyNo, 'deadline' => $deadline]);
            $this->notifications->notify(null, 'COL', 'عهدة بضاعة جديدة', "تم صرف الفاتورة {$inv['invoice_no']} في عهدتك. آخر موعد لإثبات الاستلام: {$deadline}", "/custody/{$custodyId}", 'WARNING');

            Database::commit();
            return $custodyId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
