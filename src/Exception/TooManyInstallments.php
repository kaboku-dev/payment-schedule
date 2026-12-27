<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Exception;

use DomainException;
use Kaboku\PaymentSchedule\Money;

final class TooManyInstallments extends DomainException implements PaymentScheduleException
{
    public function __construct(
        public readonly int $installmentCount,
        public readonly Money $total,
    ) {
        parent::__construct(sprintf(
            'Cannot split %d %s (minor units) into %d non-zero installments',
            $total->minorAmount,
            $total->currency->code,
            $installmentCount,
        ));
    }
}
