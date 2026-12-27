<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule;

use DateTimeImmutable;
use Kaboku\PaymentSchedule\Exception\InvalidInstallmentNumber;
use Kaboku\PaymentSchedule\Exception\NonPositiveInstallmentAmount;

final readonly class Installment
{
    public function __construct(
        public int $number,
        public DateTimeImmutable $dueDate,
        public Money $amount
    ) {
        if ($number < 1) {
            throw new InvalidInstallmentNumber($number);
        }

        if (!$amount->isPositive()) {
            throw new NonPositiveInstallmentAmount($amount);
        }
    }
}
