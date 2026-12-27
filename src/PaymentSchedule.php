<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Kaboku\PaymentSchedule\Exception\InstallmentsTotalMismatch;

/**
 * @implements IteratorAggregate<int, Installment>
 */
final readonly class PaymentSchedule implements Countable, IteratorAggregate
{
    /**
     * @param list<Installment> $installments
     */
    public function __construct(
        public Money $total,
        public array $installments
    ) {
        $sum = Money::zero($total->currency);
        foreach ($installments as $installment) {
            $sum = $sum->add($installment->amount);
        }

        if (!$sum->equals($total)) {
            throw new InstallmentsTotalMismatch($total, $sum);
        }
    }

    public function count(): int
    {
        return count($this->installments);
    }

    /**
     * @return ArrayIterator<int, Installment>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->installments);
    }
}
