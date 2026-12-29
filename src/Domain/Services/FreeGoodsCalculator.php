<?php
// src/Domain/Services/FreeGoodsCalculator.php - خدمة حساب البضاعة الإضافية 30% لكل صنف (BR-018..021, OPEN-01)

namespace App\Domain\Services;

use App\Domain\RoundingPolicy;

class FreeGoodsCalculator
{
    /** @var float */
    private $rate;

    /** @var string */
    private $rounding;

    public function __construct(float $rate = 0.30, string $rounding = RoundingPolicy::FLOOR)
    {
        $this->rate = $rate;
        $this->rounding = $rounding;
    }

    public function getRate(): float
    {
        return $this->rate;
    }

    public function getRounding(): string
    {
        return $this->rounding;
    }

    public function calculate(int $paidQty, int $packSize = 1): int
    {
        if ($paidQty <= 0) {
            return 0;
        }
        $raw = $paidQty * $this->rate;

        switch ($this->rounding) {
            case RoundingPolicy::NEAREST:
                return (int)round($raw);
            case RoundingPolicy::CEILING:
                return (int)ceil($raw);
            case RoundingPolicy::BY_PACK:
                $ps = max(1, $packSize);
                return (int)(floor($raw / $ps) * $ps);
            case RoundingPolicy::FLOOR:
            default:
                return (int)floor($raw);
        }
    }
}
