<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule;

use DateTimeImmutable;
use Kaboku\PaymentSchedule\Discount\Discount;
use Kaboku\PaymentSchedule\Exception\InvalidInstallmentCount;
use Kaboku\PaymentSchedule\Exception\NonPositivePrice;
use Kaboku\PaymentSchedule\Exception\TooManyInstallments;

final readonly class PaymentScheduleGenerator
{
    /**
     * @param list<Discount> $discounts
     */
    public function generate(
        Money $price,
        array $discounts,
        int $installmentCount,
        DateTimeImmutable $firstDueDate,
        Frequency $frequency
    ): PaymentSchedule {
        if (!$price->isPositive()) {
            throw new NonPositivePrice($price);
        }

        if ($installmentCount < 1) {
            throw new InvalidInstallmentCount($installmentCount);
        }

        $total = $price;
        foreach ($discounts as $discount) {
            $total = $total->subtract($discount->amountOff($total));
        }

        if ($total->isZero()) {
            return new PaymentSchedule($total, []);
        }

        if ($total->minorAmount < $installmentCount) {
            throw new TooManyInstallments($installmentCount, $total);
        }

        $installments = [];
        foreach ($total->allocate($installmentCount) as $index => $amount) {
            $installments[] = new Installment(
                $index + 1,
                $frequency->dueDate($firstDueDate, $index),
                $amount
            );
        }

        return new PaymentSchedule($total, $installments);
    }
}
