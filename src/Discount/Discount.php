<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Discount;

use Kaboku\PaymentSchedule\Money;

interface Discount
{
    /**
     * Returns the amount to take off $base: from zero to $base inclusive, in the currency of $base.
     */
    public function amountOff(Money $base): Money;
}
