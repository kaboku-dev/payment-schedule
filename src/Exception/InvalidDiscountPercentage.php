<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;

final class InvalidDiscountPercentage extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly int $basisPoints
    ) {
        parent::__construct(
            "Discount percentage must be between 0 and 10000 basis points, got {$basisPoints}",
        );
    }
}
