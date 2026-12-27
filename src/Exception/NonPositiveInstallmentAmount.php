<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;
use Kaboku\PaymentSchedule\Money;

final class NonPositiveInstallmentAmount extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly Money $amount
    ) {
        parent::__construct(sprintf(
            'Installment amount must be positive, got %d %s (minor units)',
            $amount->minorAmount,
            $amount->currency->code,
        ));
    }
}
