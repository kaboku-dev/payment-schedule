<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;

final class InvalidCurrencyCode extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly string $currencyCode
    ) {
        parent::__construct("Invalid currency code: \"{$currencyCode}\"");
    }
}
