<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;

final class InvalidInstallmentCount extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly int $installmentCount
    ) {
        parent::__construct("Installment count must be at least 1, got {$installmentCount}");
    }
}
