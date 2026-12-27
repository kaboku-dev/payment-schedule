<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;
use Kaboku\PaymentSchedule\Money;

final class InstallmentsTotalMismatch extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly Money $expected,
        public readonly Money $actual
    ) {
        parent::__construct(sprintf(
            'Installments must add up to %d %s (minor units), got %d',
            $expected->minorAmount,
            $expected->currency->code,
            $actual->minorAmount,
        ));
    }
}
