<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;

final class InvalidInstallmentNumber extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly int $number
    ) {
        parent::__construct("Installment number must be at least 1, got {$number}");
    }
}
