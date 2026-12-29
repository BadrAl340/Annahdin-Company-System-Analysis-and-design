<?php
// src/Domain/Entities/Sales.php - كيانات الطلبات والفواتير والبونص (Page 2)

namespace App\Domain\Entities;

use App\Core\DomainException;
use App\Domain\BonusStatus;
use App\Domain\InvoiceStatus;
use App\Domain\OrderStatus;

class CustomerOrder {
    public $orderId;
    public $orderNo;
    public $branchId;
    public $customerId;
    public $salesRepId;
    public $collectorId;
    public $doctorId;
    public $reissuedFromOrderId;
    public $status = OrderStatus::DRAFT;
    public $estimatedTotal = 0.0;
    public $createdAt;
    public $submittedAt;
    public $decidedAt;
    public $cancelReason;

    public function isEditable(): bool {
        return $this->status === OrderStatus::DRAFT; // مقفولة بعد الإرسال (BR-003)
    }

    public function assertCanSubmit(): void {
        if (!$this->isEditable()) {
            throw new DomainException('لا يمكن إرسال طلبية ليست في حالة مسودة.');
        }
    }

    public function assertCanDecide(): void {
        if (!in_array($this->status, [OrderStatus::SUBMITTED, OrderStatus::UNDER_REVIEW], true)) {
            throw new DomainException('لا يمكن اعتماد أو إلغاء هذه الطلبية في حالتها الحالية.');
        }
    }

    public function assertCanCancel(string $reason): void {
        $this->assertCanDecide();
        if (trim($reason) === '') {
            throw new DomainException('يجب تسجيل سبب إلغاء الطلبية (BR-013 / FR-044).');
        }
    }

    public function assertCanReissue(): void {
        if ($this->status !== OrderStatus::CANCELLED) {
            throw new DomainException('إعادة الإصدار متاحة فقط للطلبيات الملغاة (BR-012).');
        }
    }
}

class OrderItem {
    public $orderItemId;
    public $orderId;
    public $productId;
    public $requestedQty;
    public $unitPrice;
    public $estimatedFreeQty = 0;

    public function lineEstimate(): float {
        return round((int)$this->requestedQty * (float)$this->unitPrice, 2);
    }
}

class OrderStatusHistory {
    public $historyId;
    public $orderId;
    public $fromStatus;
    public $toStatus;
    public $changedAt;
    public $changedBy;
}

class Invoice {
    public $invoiceId;
    public $invoiceNo;
    public $orderId;
    public $customerId;
    public $collectorId;
    public $accountantId;
    public $status = InvoiceStatus::ISSUED;
    public $totalAmount = 0.0;
    public $paidAmount = 0.0;
    public $remainingAmount = 0.0;
    public $issuedAt;

    public function isFullyPaid(): bool {
        return (float)$this->remainingAmount <= 0.009;
    }

    public function assertCanApplyAllocation(float $amount): void {
        if ($this->status === InvoiceStatus::CANCELLED) {
            throw new DomainException('لا يمكن تخصيص دفعة لفاتورة ملغاة.');
        }
        if ($amount <= 0) {
            throw new DomainException('مبلغ التخصيص يجب أن يكون أكبر من صفر.');
        }
        if ($amount > ((float)$this->remainingAmount + 0.009)) {
            throw new DomainException('مبلغ التخصيص يتجاوز المتبقي من قيمة الفاتورة (FR-155).');
        }
    }
}

class InvoiceItem {
    public $invoiceItemId;
    public $invoiceId;
    public $productId;
    public $paidQuantity;
    public $freeQuantity;
    public $unitPrice;
    public $discount = 0.0;

    public function totalQuantity(): int { return (int)$this->paidQuantity + (int)$this->freeQuantity; }
    public function lineTotal(): float { return max(0.0, round((int)$this->paidQuantity * (float)$this->unitPrice - (float)$this->discount, 2)); }
}

class InvoiceCopy {
    public $copyId;
    public $invoiceId;
    public $copyType;
    public $printedAt;
    public $handedOver = false;
}

class Doctor {
    public $doctorId;
    public $name;
    public $specialty;
    public $phone;
    public $salesRepId;
    public $status = 'ACTIVE';
}

class DoctorBonus {
    public $bonusId;
    public $bonusNo;
    public $invoiceId;
    public $doctorId;
    public $calculationBase;
    public $rate = 0.10;
    public $amount;
    public $adjustedAmount = 0.0;
    public $status = BonusStatus::ACCRUED;

    public function netAmount(): float {
        return max(0.0, round((float)$this->amount - (float)$this->adjustedAmount, 2));
    }

    public function assertCanPay(): void {
        if ($this->status === BonusStatus::PAID) {
            throw new DomainException('تم صرف هذا الاستحقاق مسبقاً ولا يمكن صرفه مرتين (FR-075).');
        }
    }
}

class BonusPayment {
    public $bonusPaymentId;
    public $paymentNo;
    public $doctorId;
    public $period;
    public $periodStart;
    public $periodEnd;
    public $amountPaid;
    public $paidAt;
    public $approvedBy;
}
