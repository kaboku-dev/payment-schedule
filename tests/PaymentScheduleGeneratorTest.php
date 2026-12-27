<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use DateTimeImmutable;
use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Discount\Discount;
use Kaboku\PaymentSchedule\Discount\FixedAmountDiscount;
use Kaboku\PaymentSchedule\Discount\PercentageDiscount;
use Kaboku\PaymentSchedule\Exception\CurrencyMismatch;
use Kaboku\PaymentSchedule\Exception\InvalidInstallmentCount;
use Kaboku\PaymentSchedule\Exception\NonPositivePrice;
use Kaboku\PaymentSchedule\Exception\TooManyInstallments;
use Kaboku\PaymentSchedule\Frequency;
use Kaboku\PaymentSchedule\Installment;
use Kaboku\PaymentSchedule\Money;
use Kaboku\PaymentSchedule\PaymentSchedule;
use Kaboku\PaymentSchedule\PaymentScheduleGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentScheduleGeneratorTest extends TestCase
{
    /**
     * @param list<array{int, string, int}> $expected
     */
    #[DataProvider('schedules')]
    public function testGeneratesInstallments(
        int $price,
        int $installmentCount,
        string $firstDueDate,
        Frequency $frequency,
        array $expected
    ): void {
        $schedule = (new PaymentScheduleGenerator())->generate(
            self::usd($price),
            [],
            $installmentCount,
            new DateTimeImmutable($firstDueDate),
            $frequency,
        );

        self::assertSame($expected, array_map(
            static fn(Installment $installment): array => [
                $installment->number,
                $installment->dueDate->format('Y-m-d'),
                $installment->amount->minorAmount,
            ],
            $schedule->installments,
        ));
        self::assertTrue($schedule->total->equals(self::usd($price)));
    }

    /**
     * @return iterable<string, array{int, int, string, Frequency, list<array{int, string, int}>}>
     */
    public static function schedules(): iterable
    {
        yield 'even split' => [9000, 3, '2027-01-15', Frequency::Quarterly, [
            [1, '2027-01-15', 3000],
            [2, '2027-04-15', 3000],
            [3, '2027-07-15', 3000],
        ]];
        yield 'remainder goes to the first installments' => [11, 3, '2028-01-31', Frequency::Monthly, [
            [1, '2028-01-31', 4],
            [2, '2028-02-29', 4],
            [3, '2028-03-31', 3],
        ]];
        yield 'single installment' => [10000, 1, '2027-01-31', Frequency::Annually, [
            [1, '2027-01-31', 10000],
        ]];
        yield 'as many installments as minor units' => [2, 2, '2027-01-15', Frequency::Monthly, [
            [1, '2027-01-15', 1],
            [2, '2027-02-15', 1],
        ]];
    }

    public function testAppliesDiscountsSequentiallyInGivenOrder(): void
    {
        $tenPercent = new PercentageDiscount(1000);
        $fixed = new FixedAmountDiscount(self::usd(1000));

        self::assertSame(8000, self::generate(10000, [$tenPercent, $fixed])->total->minorAmount);
        self::assertSame(8100, self::generate(10000, [$fixed, $tenPercent])->total->minorAmount);
    }

    /**
     * @param list<Discount> $discounts
     */
    #[DataProvider('discountedPrices')]
    public function testInstallmentsAddUpToDiscountedPrice(
        int $price,
        array $discounts,
        int $installmentCount,
        int $expectedTotal
    ): void {
        $schedule = self::generate($price, $discounts, $installmentCount);

        $amounts = array_map(
            static fn(Installment $installment): int => $installment->amount->minorAmount,
            $schedule->installments,
        );

        self::assertCount($installmentCount, $schedule);
        self::assertSame($expectedTotal, $schedule->total->minorAmount);
        self::assertSame($expectedTotal, array_sum($amounts));
    }

    /**
     * @return iterable<string, array{int, list<Discount>, int, int}>
     */
    public static function discountedPrices(): iterable
    {
        yield 'no discounts' => [100, [], 7, 100];
        yield 'smallest price' => [1, [], 1, 1];
        yield 'rounded percentage' => [1999, [new PercentageDiscount(1250)], 7, 1749];
        yield 'several discounts' => [
            99999,
            [
                new PercentageDiscount(1000),
                new FixedAmountDiscount(self::usd(500)),
                new PercentageDiscount(333),
            ],
            12,
            86519,
        ];
    }

    /**
     * @param list<Discount> $discounts
     */
    #[DataProvider('fullDiscounts')]
    public function testReturnsEmptyScheduleWhenNothingIsLeftToPay(array $discounts): void
    {
        $schedule = self::generate(10000, $discounts);

        self::assertCount(0, $schedule);
        self::assertTrue($schedule->total->equals(self::usd(0)));
    }

    /**
     * @return iterable<string, array{list<Discount>}>
     */
    public static function fullDiscounts(): iterable
    {
        yield '100 %' => [[new PercentageDiscount(10000)]];
        yield 'fixed amount above the price' => [[new FixedAmountDiscount(self::usd(10001))]];
        yield 'another discount after the price reached zero' => [[
            new PercentageDiscount(10000),
            new FixedAmountDiscount(self::usd(500)),
        ]];
    }

    #[DataProvider('nonPositivePrices')]
    public function testRejectsNonPositivePrice(int $price): void
    {
        try {
            self::generate($price);
        } catch (NonPositivePrice $exception) {
            self::assertSame($price, $exception->price->minorAmount);

            return;
        }

        self::fail('Expected NonPositivePrice to be thrown');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function nonPositivePrices(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    /**
     * @param list<Discount> $discounts
     */
    #[DataProvider('invalidInstallmentCounts')]
    public function testRejectsInstallmentCountBelowOne(int $installmentCount, array $discounts): void
    {
        try {
            self::generate(10000, $discounts, $installmentCount);
        } catch (InvalidInstallmentCount $exception) {
            self::assertSame($installmentCount, $exception->installmentCount);

            return;
        }

        self::fail('Expected InvalidInstallmentCount to be thrown');
    }

    /**
     * @return iterable<string, array{int, list<Discount>}>
     */
    public static function invalidInstallmentCounts(): iterable
    {
        yield 'zero' => [0, []];
        yield 'negative' => [-1, []];
        yield 'zero, even when nothing is left to pay' => [0, [new PercentageDiscount(10000)]];
    }

    public function testRejectsMoreInstallmentsThanMinorUnitsLeftAfterDiscounts(): void
    {
        try {
            self::generate(100, [new FixedAmountDiscount(self::usd(98))], 3);
        } catch (TooManyInstallments $exception) {
            self::assertSame(3, $exception->installmentCount);
            self::assertSame(2, $exception->total->minorAmount);

            return;
        }

        self::fail('Expected TooManyInstallments to be thrown');
    }

    /**
     * @param list<Discount> $discounts
     */
    #[DataProvider('discountsInAnotherCurrency')]
    public function testRejectsDiscountInAnotherCurrency(array $discounts): void
    {
        try {
            self::generate(10000, $discounts);
        } catch (CurrencyMismatch $exception) {
            self::assertSame('USD', $exception->expected->code);
            self::assertSame('EUR', $exception->actual->code);

            return;
        }

        self::fail('Expected CurrencyMismatch to be thrown');
    }

    /**
     * @return iterable<string, array{list<Discount>}>
     */
    public static function discountsInAnotherCurrency(): iterable
    {
        $euroDiscount = new FixedAmountDiscount(Money::ofMinor(500, new Currency('EUR')));

        yield 'only discount' => [[$euroDiscount]];
        yield 'after the price reached zero' => [[new PercentageDiscount(10000), $euroDiscount]];
    }

    /**
     * @param list<Discount> $discounts
     */
    private static function generate(int $price, array $discounts = [], int $installmentCount = 3): PaymentSchedule
    {
        return (new PaymentScheduleGenerator())->generate(
            self::usd($price),
            $discounts,
            $installmentCount,
            new DateTimeImmutable('2027-01-31'),
            Frequency::Monthly,
        );
    }

    private static function usd(int $minorAmount): Money
    {
        return Money::ofMinor($minorAmount, new Currency('USD'));
    }
}
