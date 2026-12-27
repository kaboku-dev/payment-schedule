<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;

final class InvalidPartCount extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly int $partCount
    ) {
        parent::__construct("Cannot allocate into {$partCount} parts, at least 1 is required");
    }
}
