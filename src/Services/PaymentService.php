<?php
// src/Services/PaymentService.php - إدارة المدفوعات والتحصيل وتخصيص دفعة على عدة فواتير UC-06 (FR-145..159, BR-035..039)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\PaymentStatus;
use App\Domain\Security\UserPrincipal;
use App\Domain\TxType;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentAllocationRepository;
use App\Repositories\PaymentRepository;

class PaymentService
{
    private $payments;
    private $allocations;
    private $invoices;
    private $accountService;
    private $audit;

    public function __construct()
    {
        $this->payments = new PaymentRepository();
        $this->allocations = new PaymentAllocationRepository();
        $this->invoices = new InvoiceRepository();
        $this->accountService = new AccountService();
        $this->audit = new AuditService();
    }

    public function listFiltered(array $filter = []): array { return $this->payments->listFiltered($filter); }
    public function findById(string $id): ?array { return $this->payments->findById($id); }
    public function getAllocations(string $paymentId): array { return $this->allocations->forPayment($paymentId); }
    public function forInvoice(string $invoiceId): array { return $this->allocations->forInvoice($invoiceId); }

    public function collect(array $d, UserPrincipal $actor): string
    {
        $amount = round((float)($d['amount'] ?? 0), 2);
        if ($amount <= 0 || empty($d['customer_id'])) {
            throw new DomainException('يرجى تحديد العميل وإدخال مبلغ صحيح أكبر من صفر.');
        }
        $collectorId = !empty($d['collector_id']) ? $d['collector_id'] : $actor->employeeId;
        if (!$collectorId) {
            throw new DomainException('يجب تحديد المحصّل الذي استلم المبلغ.');
        }

        $id = Uuid::v4();
        $receiptNo = Uuid::docNo('PAY');
        $this->payments->create([
            'payment_id' => $id,
            'receipt_no' => $receiptNo,
            'customer_id' => $d['customer_id'],
            'collector_id' => $collectorId,
            'amount' => $amount,
            'method' => $d['method'] ?? 'CASH',
            'notes' => trim($d['notes'] ?? ''),
            'paid_at' => !empty($d['paid_at']) ? $d['paid_at'] : date('Y-m-d H:i:s'),
        ]);
        $this->audit->record($actor, 'PAYMENT_COLLECTED', 'Payment', $id, $receiptNo, null, ['amount' => $amount, 'customer_id' => $d['customer_id']]);
        return $id;
    }

    public function receiveByAccountant(string $paymentId, UserPrincipal $actor): void
    {
        // BR-038/039: المحاسب يستلم المبلغ من المحصل ويحدث حساب العميل وحساب المحصل ذرياً (NFR-015)
        $pay = $this->payments->findById($paymentId);
        if (!$pay) {
            throw new DomainException('سند القبض غير موجود.');
        }
        if ($pay['status'] !== PaymentStatus::COLLECTED) {
            throw new DomainException('تم تسجيل استلام هذا السند مسبقاً.');
        }
        $accountantId = $actor->employeeId ?: $pay['collector_id'];

        Database::beginTransaction();
        try {
            $this->payments->markReceived($paymentId, $accountantId);

            $custAcc = $this->accountService->ensureAccount('CUSTOMER', $pay['customer_id']);
            $colAcc = $this->accountService->ensureAccount('COLLECTOR', $pay['collector_id']);

            // تخفيض مديونية العميل (دائن)
            $this->accountService->post(
                $custAcc['account_id'],
                TxType::PAYMENT,
                0.00,
                (float)$pay['amount'],
                'Payment',
                $paymentId,
                $pay['receipt_no'],
                "سند قبض رقم {$pay['receipt_no']} (مستلم عبر المحصّل)",
                $actor->userId,
                $colAcc['account_id']
            );

            // تخفيض رصيد عهدة المحصّل المالية (دائن)
            $this->accountService->post(
                $colAcc['account_id'],
                TxType::PAYMENT,
                0.00,
                (float)$pay['amount'],
                'Payment',
                $paymentId,
                $pay['receipt_no'],
                "توريد نقدي من المحصّل بموجب سند {$pay['receipt_no']}",
                $actor->userId,
                $colAcc['account_id']
            );

            $this->audit->record($actor, 'PAYMENT_RECEIVED_BY_ACCOUNTANT', 'Payment', $paymentId, $pay['receipt_no'], ['status' => 'COLLECTED'], ['status' => 'RECEIVED']);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function allocateToInvoices(string $paymentId, array $allocationMap, UserPrincipal $actor): void
    {
        // FR-150..155 & BR-035..037: دعم الدفع الجزئي وتخصيص دفعة واحدة على عدة فواتير ذرياً
        $pay = $this->payments->findById($paymentId);
        if (!$pay) {
            throw new DomainException('سند القبض غير موجود.');
        }
        if ($pay['status'] === PaymentStatus::COLLECTED) {
            throw new DomainException('يجب تسجيل استلام المبلغ لدى المحاسب أولاً قبل توزيعه على الفواتير.');
        }

        $available = (float)$pay['unallocated_amount'];
        $toAllocateTotal = 0.0;
        $cleanMap = [];

        foreach ($allocationMap as $invoiceId => $rawAmt) {
            $amt = round((float)$rawAmt, 2);
            if ($amt <= 0) {
                continue;
            }
            $inv = $this->invoices->findById($invoiceId);
            if (!$inv) {
                throw new DomainException('إحدى الفواتير المحددة غير موجودة.');
            }
            if ($inv['customer_id'] !== $pay['customer_id']) {
                throw new DomainException("الفاتورة {$inv['invoice_no']} لا تخص هذا العميل.");
            }
            if ($inv['status'] === 'CANCELLED') {
                throw new DomainException("لا يمكن تخصيص مبلغ لفاتورة ملغاة ({$inv['invoice_no']}).");
            }
            if ($amt > ((float)$inv['remaining_amount'] + 0.009)) {
                throw new DomainException("المبلغ المخصص ({$amt}) يتجاوز الرصيد المتبقي للفاتورة {$inv['invoice_no']} ({$inv['remaining_amount']}) (FR-155).");
            }
            $toAllocateTotal += $amt;
            $cleanMap[$invoiceId] = ['invoice' => $inv, 'amount' => $amt];
        }

        if (empty($cleanMap)) {
            throw new DomainException('يرجى إدخال مبلغ مخصص لفاتورة واحدة على الأقل.');
        }
        if ($toAllocateTotal > ($available + 0.009)) {
            throw new DomainException("إجمالي التخصيص ({$toAllocateTotal}) يتجاوز الرصيد غير الموزع من الدفعة ({$available}).");
        }

        Database::beginTransaction();
        try {
            foreach ($cleanMap as $invoiceId => $entry) {
                $inv = $entry['invoice'];
                $amt = $entry['amount'];
                $this->allocations->create([
                    'allocation_id' => Uuid::v4(),
                    'payment_id' => $paymentId,
                    'invoice_id' => $invoiceId,
                    'allocated_amount' => $amt,
                    'allocated_by' => $actor->userId,
                ]);
                $newPaid = round((float)$inv['paid_amount'] + $amt, 2);
                $newRemaining = max(0.0, round((float)$inv['total_amount'] - $newPaid, 2));
                $this->invoices->updateAmounts($invoiceId, $newPaid, $newRemaining);
            }

            $newAllocated = round((float)$pay['allocated_amount'] + $toAllocateTotal, 2);
            $newUnallocated = max(0.0, round((float)$pay['amount'] - $newAllocated, 2));
            $newStatus = $newUnallocated <= 0.009 ? PaymentStatus::ALLOCATED : PaymentStatus::PARTIALLY_ALLOCATED;
            $this->payments->updateAllocations($paymentId, $newAllocated, $newUnallocated, $newStatus);

            $this->audit->record($actor, 'PAYMENT_ALLOCATED', 'Payment', $paymentId, $pay['receipt_no'], null, ['allocated' => $toAllocateTotal, 'invoices_count' => count($cleanMap)]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
