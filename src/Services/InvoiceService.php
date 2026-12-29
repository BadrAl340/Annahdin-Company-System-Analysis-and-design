<?php
// src/Services/InvoiceService.php - إصدار الفواتير UC-03 (4 نسخ، مجاني 30%، بونص 10%، منع التكرار FR-063)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\CopyType;
use App\Domain\InvoiceStatus;
use App\Domain\OrderStatus;
use App\Domain\Security\UserPrincipal;
use App\Domain\Services\FreeGoodsCalculator;
use App\Domain\TxType;
use App\Repositories\CustomerOrderRepository;
use App\Repositories\InvoiceCopyRepository;
use App\Repositories\InvoiceRepository;

class InvoiceService
{
    private $invoices;
    private $copies;
    private $orders;
    private $orderService;
    private $bonusService;
    private $accountService;
    private $settings;
    private $audit;
    private $notifications;

    public function __construct()
    {
        $this->invoices = new InvoiceRepository();
        $this->copies = new InvoiceCopyRepository();
        $this->orders = new CustomerOrderRepository();
        $this->orderService = new OrderService();
        $this->bonusService = new BonusService();
        $this->accountService = new AccountService();
        $this->settings = new SettingsService();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    public function listFiltered(array $filter = []): array { return $this->invoices->listFiltered($filter); }
    public function findById(string $id): ?array { return $this->invoices->findById($id); }
    public function getItems(string $id): array { return $this->invoices->getItems($id); }
    public function getCopies(string $id): array { return $this->copies->forInvoice($id); }

    public function issueFromOrder(string $orderId, UserPrincipal $actor): string
    {
        $order = $this->orders->findById($orderId);
        if (!$order) {
            throw new DomainException('الطلبية غير موجودة.');
        }
        if ($order['status'] !== OrderStatus::APPROVED) {
            throw new DomainException('لا يمكن إصدار فاتورة إلا لطلبية معتمدة من المحصّل (FR-055).');
        }
        // FR-063: منع إصدار فاتورتين لنفس الطلبية المعتمدة
        if ($this->invoices->findByOrderId($orderId)) {
            throw new DomainException('تم إصدار فاتورة لهذه الطلبية مسبقاً ولا يمكن تكرارها (FR-063).');
        }
        $accountantId = $actor->employeeId ?: $order['collector_id'];
        $items = $this->orders->getItems($orderId);
        if (empty($items)) {
            throw new DomainException('الطلبية لا تحتوي على أصناف.');
        }

        $rate = (float)$this->settings->get('free_goods_rate', 0.30);
        $rounding = (string)$this->settings->get('free_goods_rounding', 'FLOOR');
        $fgCalc = new FreeGoodsCalculator($rate, $rounding);

        $invoiceId = Uuid::v4();
        $invoiceNo = Uuid::docNo('INV');

        Database::beginTransaction();
        try {
            $subtotal = 0.0;
            $preparedItems = [];
            foreach ($items as $it) {
                $paidQty = (int)$it['requested_qty'];
                $freeQty = $fgCalc->calculate($paidQty, (int)$it['pack_size']); // BR-018/019 لكل صنف
                $unitPrice = (float)$it['unit_price'];
                $lineTotal = round($paidQty * $unitPrice, 2); // الكمية المجانية لا تُحتسب مالياً (BR-021)
                $subtotal += $lineTotal;
                $preparedItems[] = [
                    'invoice_item_id' => Uuid::v4(),
                    'invoice_id' => $invoiceId,
                    'product_id' => $it['product_id'],
                    'paid_quantity' => $paidQty,
                    'free_quantity' => $freeQty,
                    'unit_price' => $unitPrice,
                    'discount' => 0.00,
                    'line_total' => $lineTotal,
                ];
            }

            $invoiceData = [
                'invoice_id' => $invoiceId,
                'invoice_no' => $invoiceNo,
                'order_id' => $orderId,
                'branch_id' => $order['branch_id'],
                'customer_id' => $order['customer_id'],
                'sales_rep_id' => $order['sales_rep_id'],
                'collector_id' => $order['collector_id'],
                'accountant_id' => $accountantId,
                'doctor_id' => $order['doctor_id'],
                'status' => InvoiceStatus::ISSUED,
                'subtotal' => round($subtotal, 2),
                'discount_total' => 0.00,
                'total_amount' => round($subtotal, 2),
            ];
            $this->invoices->create($invoiceData);

            foreach ($preparedItems as $pi) {
                $this->invoices->addItem($pi);
            }

            // FR-061: إصدار 4 نسخ للفاتورة (المخازن، العميل، الأرشفة، الإدارة العامة)
            foreach ([CopyType::WAREHOUSE, CopyType::CUSTOMER, CopyType::ARCHIVE, CopyType::GENERAL_ADMIN] as $copyType) {
                $this->copies->create([
                    'copy_id' => Uuid::v4(),
                    'invoice_id' => $invoiceId,
                    'copy_type' => $copyType,
                ]);
            }

            // تحديث حالة الطلبية
            $this->orderService->markStatus($orderId, OrderStatus::INVOICED, "إصدار فاتورة رقم {$invoiceNo}", $actor->userId);

            // قيد الفاتورة في حساب العميل (مدين) - NFR-015 عملية ذرية
            $custAcc = $this->accountService->ensureAccount('CUSTOMER', $order['customer_id']);
            $colAcc = $this->accountService->ensureAccount('COLLECTOR', $order['collector_id']);
            $this->accountService->post(
                $custAcc['account_id'],
                TxType::INVOICE,
                round($subtotal, 2),
                0.00,
                'Invoice',
                $invoiceId,
                $invoiceNo,
                "فاتورة مبيعات رقم {$invoiceNo}",
                $actor->userId,
                $colAcc['account_id']
            );

            // إصدار مستند البونص النقدي المستقل للدكتور إن وُجد (BR-014..016)
            $this->bonusService->issueForInvoice($invoiceData, $actor);

            $this->audit->record($actor, 'INVOICE_ISSUED', 'Invoice', $invoiceId, $invoiceNo, null, ['order_no' => $order['order_no'], 'total' => $subtotal]);
            $this->notifications->notify(null, 'WH', 'فاتورة جديدة للتجهيز', "الفاتورة رقم {$invoiceNo} بانتظار التجهيز والصرف من المخزن.", "/issues/prepare/{$invoiceId}", 'INFO');

            Database::commit();
            return $invoiceId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function markCopyHandedOver(string $copyId, UserPrincipal $actor): void
    {
        $this->copies->markHandedOver($copyId);
        $this->audit->record($actor, 'INVOICE_COPY_HANDED', 'InvoiceCopy', $copyId, $copyId);
    }

    public function cancel(string $invoiceId, string $reason, UserPrincipal $actor): void
    {
        // FR-064/065 & NFR-009: لا حذف نهائي، فقط إلغاء موثق بصلاحية خاصة
        $inv = $this->invoices->findById($invoiceId);
        if (!$inv) {
            throw new DomainException('الفاتورة غير موجودة.');
        }
        if ($inv['status'] === InvoiceStatus::CANCELLED) {
            throw new DomainException('الفاتورة ملغاة مسبقاً.');
        }
        if ((float)$inv['paid_amount'] > 0) {
            throw new DomainException('لا يمكن إلغاء فاتورة تحتوي على دفعات مسددة.');
        }
        if (trim($reason) === '') {
            throw new DomainException('سبب إلغاء الفاتورة إلزامي.');
        }

        Database::beginTransaction();
        try {
            $this->invoices->cancel($invoiceId, trim($reason), $actor->userId);
            $custAcc = $this->accountService->ensureAccount('CUSTOMER', $inv['customer_id']);
            $this->accountService->post(
                $custAcc['account_id'],
                TxType::ADJUSTMENT,
                0.00,
                (float)$inv['total_amount'],
                'InvoiceCancel',
                $invoiceId,
                $inv['invoice_no'],
                "عكس قيد فاتورة ملغاة {$inv['invoice_no']}: {$reason}",
                $actor->userId
            );
            $this->audit->record($actor, 'INVOICE_CANCELLED', 'Invoice', $invoiceId, $inv['invoice_no'], ['status' => $inv['status']], ['status' => 'CANCELLED', 'reason' => $reason]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
