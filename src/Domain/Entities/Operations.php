<?php
// src/Domain/Entities/Operations.php - كيانات المخزون والصرف والاستلام والعهدة والتالف (Page 3)

namespace App\Domain\Entities;

use App\Core\DomainException;

class Product {
    public $productId;
    public $code;
    public $name;
    public $unit;
    public $unitPrice;
    public $packSize = 1;
    public $active = true;
}

class Batch {
    public $batchId;
    public $productId;
    public $batchNo;
    public $productionDate;
    public $expiryDate;

    public function isExpired(string $today): bool {
        return $this->expiryDate <= $today;
    }

    public function daysToExpiry(string $today): int {
        $d1 = new \DateTime($today);
        $d2 = new \DateTime($this->expiryDate);
        return (int)$d1->diff($d2)->format('%r%a');
    }
}

class Warehouse {
    public $warehouseId;
    public $branchId;
    public $name;
}

class Inventory {
    public $inventoryId;
    public $warehouseId;
    public $productId;
    public $batchId;
    public $quantity = 0.0;
    public $status;

    public function isAvailable(float $qty): bool {
        return $this->status === 'AVAILABLE' && (float)$this->quantity >= $qty;
    }

    public function assertCanIssue(float $qty): void {
        if ($qty <= 0) {
            throw new DomainException('الكمية المصروفة يجب أن تكون أكبر من صفر.');
        }
        if (!$this->isAvailable($qty)) {
            throw new DomainException('الكمية المطلوب صرفها تتجاوز الرصيد المتاح (FR-094 / NFR-017).');
        }
    }
}

class StockMovement {
    public $movementId;
    public $inventoryId;
    public $movementType;
    public $quantity;
    public $movedAt;
    public $refDocType;
    public $refDocId;
    public $performedBy;
}

class StockCount {
    public $countId;
    public $countNo;
    public $warehouseId;
    public $status;
    public $countedAt;
}

class StockCountLine {
    public $lineId;
    public $countId;
    public $inventoryId;
    public $bookQty;
    public $actualQty;
    public $difference;
}

class Supplier {
    public $supplierId;
    public $name;
    public $phone;
}

class StockReceipt {
    public $receiptId;
    public $receiptNo;
    public $sourceType;
    public $sourceDocNo;
    public $receivedAt;
    public $status;
}

class StockReceiptItem {
    public $itemId;
    public $receiptId;
    public $documentQty;
    public $receivedQty;
    public $shortageQty;
    public $condition;

    public function calculateShortage(): float {
        return max(0.0, round((float)$this->documentQty - (float)$this->receivedQty, 3));
    }
}

class StockIssue {
    public $issueId;
    public $issueNo;
    public $invoiceId;
    public $issuedAt;
    public $status;
    public $notes;
}

class StockIssueItem {
    public $itemId;
    public $issueId;
    public $requestedQty;
    public $freeQty;
    public $preparedQty;
    public $shortageNote;

    public function difference(): float {
        return round(((float)$this->requestedQty + (float)$this->freeQty) - (float)$this->preparedQty, 3);
    }
}

class CollectorCustody {
    public $custodyId;
    public $custodyNo;
    public $issueId;
    public $invoiceId;
    public $collectorId;
    public $issuedAt;
    public $proofDeadline;
    public $status;

    public static function computeDeadline(string $issuedAt, int $days = 2, string $mode = 'CALENDAR'): string {
        $dt = new \DateTime($issuedAt);
        if ($mode === 'WORKING') {
            $added = 0;
            while ($added < $days) {
                $dt->modify('+1 day');
                // عطلة نهاية الأسبوع: الجمعة (5)
                if ((int)$dt->format('N') !== 5) {
                    $added++;
                }
            }
            return $dt->format('Y-m-d H:i:s');
        }
        $dt->modify("+{$days} days");
        return $dt->format('Y-m-d H:i:s');
    }

    public function isOverdue(string $now): bool {
        return $this->status === 'IN_CUSTODY' && $now > $this->proofDeadline;
    }
}

class CustodyLine {
    public $lineId;
    public $issuedQty;
    public $deliveredQty;
    public $returnedQty;

    public function outstanding(): float {
        return max(0.0, round((float)$this->issuedQty - (float)$this->deliveredQty - (float)$this->returnedQty, 3));
    }
}

class DeliveryProof {
    public $proofId;
    public $custodyId;
    public $deliveredAt;
    public $proofType;
    public $attachmentUrl;
    public $submittedAt;
    public $isLate = false;
}

class DamagedStock {
    public $damagedId;
    public $damagedNo;
    public $warehouseId;
    public $productId;
    public $batchId;
    public $quantity;
    public $reason;
    public $source;
    public $photos = [];
    public $status;
    public $finalDecision;
    public $decidedBy;
}
