<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule;

use DateTimeImmutable;
use Kaboku\PaymentSchedule\Exception\NegativeInstallmentIndex;

enum Frequency: int
{
    case Monthly = 1;
    case Quarterly = 3;
    case SemiAnnually = 6;
    case Annually = 12;

    public function dueDate(DateTimeImmutable $firstDueDate, int $index): DateTimeImmutable
    {
        if ($index < 0) {
            throw new NegativeInstallmentIndex($index);
        }

        $monthsToAdd = $index * $this->value;
        $monthsFromYearStart = (int) $firstDueDate->format('n') - 1 + $monthsToAdd;

        $year = (int) $firstDueDate->format('Y') + intdiv($monthsFromYearStart, 12);
        $month = $monthsFromYearStart % 12 + 1;

        $daysInMonth = (int) $firstDueDate->setDate($year, $month, 1)->format('t');
        $day = min((int) $firstDueDate->format('j'), $daysInMonth);

        return $firstDueDate->setDate($year, $month, $day);
    }
}
