<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;
use Kaboku\PaymentSchedule\Money;

final class NegativeDiscountAmount extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly Money $amount
    ) {
        parent::__construct(sprintf(
            'Discount amount must not be negative, got %d %s (minor units)',
            $amount->minorAmount,
            $amount->currency->code,
        ));
    }
}
