<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;

final class NegativeInstallmentIndex extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly int $index
    ) {
        parent::__construct("Installment index must not be negative, got {$index}");
    }
}
