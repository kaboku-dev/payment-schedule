<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;
use Kaboku\PaymentSchedule\Money;

final class NonPositivePrice extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly Money $price
    ) {
        parent::__construct(sprintf(
            'Price must be positive, got %d %s (minor units)',
            $price->minorAmount,
            $price->currency->code,
        ));
    }
}
