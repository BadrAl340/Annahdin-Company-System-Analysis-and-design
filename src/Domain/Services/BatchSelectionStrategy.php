<?php
// src/Domain/Services/BatchSelectionStrategy.php - نمط Strategy لاختيار التشغيلات (FEFO / FIFO - BR-046, OPEN-11, FR-097)

namespace App\Domain\Services;

interface BatchSelectionStrategy
{
    public function name(): string;

    /**
     * يختار التشغيلات المناسبة مع تخطي التشغيلات المنتهية الصلاحية تماماً (FR-097)
     * @param array $availableBatches عناصر تحتوي: batch_id, batch_no, expiry_date, production_date, quantity
     * @return array قائمة [batch_id, batch_no, expiry_date, allocated_qty]
     */
    public function selectBatches(array $availableBatches, float $requiredQty, string $today): array;
}

class FEFOStrategy implements BatchSelectionStrategy
{
    public function name(): string { return 'FEFO'; }

    public function selectBatches(array $availableBatches, float $requiredQty, string $today): array
    {
        // تخطي المنتهي الصلاحية (FR-097)
        $valid = array_values(array_filter($availableBatches, function ($b) use ($today) {
            return $b['expiry_date'] > $today && (float)$b['quantity'] > 0;
        }));
        usort($valid, function ($a, $b) {
            return strcmp($a['expiry_date'], $b['expiry_date']);
        });
        return BatchAllocatorHelper::allocate($valid, $requiredQty);
    }
}

class FIFOStrategy implements BatchSelectionStrategy
{
    public function name(): string { return 'FIFO'; }

    public function selectBatches(array $availableBatches, float $requiredQty, string $today): array
    {
        $valid = array_values(array_filter($availableBatches, function ($b) use ($today) {
            return $b['expiry_date'] > $today && (float)$b['quantity'] > 0;
        }));
        usort($valid, function ($a, $b) {
            return strcmp($a['production_date'], $b['production_date']);
        });
        return BatchAllocatorHelper::allocate($valid, $requiredQty);
    }
}

class BatchAllocatorHelper
{
    public static function allocate(array $sortedBatches, float $requiredQty): array
    {
        $remaining = $requiredQty;
        $selected = [];
        foreach ($sortedBatches as $b) {
            if ($remaining <= 0) {
                break;
            }
            $avail = (float)$b['quantity'];
            $take = min($avail, $remaining);
            if ($take > 0) {
                $selected[] = [
                    'batch_id' => $b['batch_id'],
                    'batch_no' => $b['batch_no'],
                    'expiry_date' => $b['expiry_date'],
                    'available_qty' => $avail,
                    'allocated_qty' => $take,
                ];
                $remaining -= $take;
            }
        }
        return $selected;
    }

    public static function makeStrategy(string $mode): BatchSelectionStrategy
    {
        return strtoupper($mode) === 'FIFO' ? new FIFOStrategy() : new FEFOStrategy();
    }
}
