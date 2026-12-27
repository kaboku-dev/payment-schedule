<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule;

use Kaboku\PaymentSchedule\Exception\InvalidCurrencyCode;

final readonly class Currency
{
    public function __construct(
        public string $code
    ) {
        if (preg_match('/^[A-Z]{3}\z/', $code) !== 1) {
            throw new InvalidCurrencyCode($code);
        }
    }

    public function equals(self $other): bool
    {
        return $other->code === $this->code;
    }
}
