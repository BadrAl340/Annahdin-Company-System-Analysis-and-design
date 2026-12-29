<?php
// src/Domain/Services/BonusCalculator.php - خدمة حساب البونص النقدي للدكاترة 10% (BR-014..016, OPEN-02)

namespace App\Domain\Services;

class BonusCalculator
{
    /** @var float */
    private $rate;

    /** @var string */
    private $baseMode;

    public function __construct(float $rate = 0.10, string $baseMode = 'BEFORE_DISCOUNT')
    {
        $this->rate = $rate;
        $this->baseMode = $baseMode;
    }

    public function getRate(): float
    {
        return $this->rate;
    }

    public function calculateBase(float $subtotal, float $discountTotal): float
    {
        if ($this->baseMode === 'AFTER_DISCOUNT') {
            return max(0.0, round($subtotal - $discountTotal, 2));
        }
        return max(0.0, round($subtotal, 2));
    }

    public function calculateAmount(float $base): float
    {
        return round($base * $this->rate, 2);
    }
}
