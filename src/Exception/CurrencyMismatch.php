<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use InvalidArgumentException;
use Kaboku\PaymentSchedule\Currency;

final class CurrencyMismatch extends InvalidArgumentException implements PaymentScheduleException
{
    public function __construct(
        public readonly Currency $expected,
        public readonly Currency $actual
    ) {
        parent::__construct("Currency mismatch: expected \"{$expected->code}\", got \"{$actual->code}\"");
    }
}
