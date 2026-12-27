<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Discount;

use Kaboku\PaymentSchedule\Exception\InvalidDiscountPercentage;
use Kaboku\PaymentSchedule\Money;

final readonly class PercentageDiscount implements Discount
{
    public function __construct(
        public int $basisPoints
    ) {
        if ($basisPoints < 0 || $basisPoints > Money::BASIS_POINTS_PER_WHOLE) {
            throw new InvalidDiscountPercentage($basisPoints);
        }
    }

    public function amountOff(Money $base): Money
    {
        return $base->percentage($this->basisPoints);
    }
}
