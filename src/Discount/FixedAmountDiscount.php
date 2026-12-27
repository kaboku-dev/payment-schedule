<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Discount;

use Kaboku\PaymentSchedule\Exception\NegativeDiscountAmount;
use Kaboku\PaymentSchedule\Money;

final readonly class FixedAmountDiscount implements Discount
{
    public function __construct(
        public Money $amount
    ) {
        if ($amount->isNegative()) {
            throw new NegativeDiscountAmount($amount);
        }
    }

    public function amountOff(Money $base): Money
    {
        return $base->min($this->amount);
    }
}
