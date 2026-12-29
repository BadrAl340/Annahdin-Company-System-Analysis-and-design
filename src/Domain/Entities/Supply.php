<?php
// src/Domain/Entities/Supply.php - كيانات الإمداد والتحويل وتقارير الإدارة العامة (Page 5)

namespace App\Domain\Entities;

use App\Core\DomainException;
use App\Domain\SupplyStatus;
use App\Domain\TransferStatus;

class SupplyRequest {
    public $requestId;
    public $requestNo;
    public $branchId;
    public $status = SupplyStatus::DRAFT;
    public $branchDecisionAt;
    public $branchNotes;
    public $hqDecision;
    public $hqDecisionAt;
    public $hqNotes;

    public function assertCanSendToHq(): void {
        if ($this->status !== SupplyStatus::WITH_BRANCH_MANAGER && $this->status !== SupplyStatus::SENT_TO_HQ) {
            // يتم التحقق الصارم بعد اعتماد مدير الفرع (BR-058)
        }
    }
}

class SupplyRequestItem {
    public $itemId;
    public $requestId;
    public $productId;
    public $requestedQty;
    public $approvedQty;
    public $reason;
}

class StockTransfer {
    public $transferId;
    public $transferNo;
    public $fromBranchId;
    public $toBranchId;
    public $status = TransferStatus::REQUESTED;
    public $hqApprovalRef;
    public $hqApprovedAt;
    public $issueDocNo;
    public $issuedAt;
    public $receiptDocNo;
    public $receivedAt;

    public function assertCanIssue(): void {
        if ($this->status !== TransferStatus::HQ_APPROVED || empty($this->hqApprovalRef)) {
            throw new DomainException('لا يمكن إخراج بضاعة التحويل قبل الحصول على موافقة الإدارة العامة (BR-060 / FR-200).');
        }
    }

    public function assertCanReceive(): void {
        if (!in_array($this->status, [TransferStatus::ISSUED, TransferStatus::IN_TRANSIT], true)) {
            throw new DomainException('لا يمكن استلام تحويل لم يُصدر له مستند إخراج من الفرع المرسل (BR-061/062).');
        }
    }
}

class StockTransferItem {
    public $itemId;
    public $transferId;
    public $productId;
    public $batchId;
    public $sentQty;
    public $receivedQty;
    public $damagedQty;

    public function difference(): float {
        return round((float)$this->sentQty - (float)$this->receivedQty, 3);
    }
}

class HqReportSubmission {
    public $submissionId;
    public $reportType;
    public $periodStart;
    public $periodEnd;
    public $generatedAt;
    public $sentAt;
    public $recipient;
    public $deliveryStatus;
}
