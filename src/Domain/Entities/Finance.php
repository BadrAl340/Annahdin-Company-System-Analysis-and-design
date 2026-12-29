<?php
// src/Domain/Entities/Finance.php - كيانات الحسابات والمدفوعات والتسويات والمرتجعات (Page 4)

namespace App\Domain\Entities;

use App\Core\DomainException;
use App\Domain\ReturnStatus;

class Payment {
    public $paymentId;
    public $receiptNo;
    public $customerId;
    public $collectorId;
    public $accountantId;
    public $amount;
    public $allocatedAmount = 0.0;
    public $unallocatedAmount = 0.0;
    public $method = 'CASH';
    public $paidAt;
    public $receivedByAccountantAt;
    public $status;
}

class PaymentAllocation {
    public $allocationId;
    public $paymentId;
    public $invoiceId;
    public $allocatedAmount;
    public $allocatedAt;
}

abstract class Account {
    public $accountId;
    public $accountCode;
    public $ownerId;
    public $balance = 0.0;
    public $openedAt;
}

class CollectorAccount extends Account {}
class CustomerAccount extends Account {}

class AccountTransaction {
    public $txId;
    public $accountId;
    public $txType;
    public $debit;
    public $credit;
    public $postedAt;
    public $refDocType;
    public $refDocId;
    public $createdBy;
}

class AccountSettlement {
    public $settlementId;
    public $periodStart;
    public $periodEnd;
    public $bookBalance;
    public $recordedPayments;
    public $difference;
    public $status;
    public $settledAt;
}

class ReturnOrder {
    public $returnId;
    public $returnNo;
    public $invoiceId;
    public $customerId;
    public $collectorId;
    public $reason;
    public $status = ReturnStatus::REQUESTED;
    public $requestedAt;

    public function assertCanInspect(): void {
        if (!in_array($this->status, [ReturnStatus::HANDED_TO_WAREHOUSE, ReturnStatus::UNDER_INSPECTION], true)) {
            throw new DomainException('يجب تسليم البضاعة المرتجعة إلى المخزن قبل فحصها (BR-049).');
        }
    }

    public function assertCanSettle(): void {
        if ($this->status !== ReturnStatus::INSPECTED) {
            throw new DomainException('لا يمكن تسوية المرتجع مالياً قبل اعتماد نتيجة الفحص.');
        }
    }
}

class ReturnItem {
    public $returnItemId;
    public $returnId;
    public $batchNo;
    public $expiryDate;
    public $returnedQty;
    public $acceptedQty;
    public $rejectedQty;
    public $inspection;
    public $rejectionReason;
}

class ReturnSettlement {
    public $settlementId;
    public $returnId;
    public $paidQtyValue;
    public $freeQtyAdjustment;
    public $totalValue;
    public $method;
    public $approvedBy;
    public $settledAt;
}
