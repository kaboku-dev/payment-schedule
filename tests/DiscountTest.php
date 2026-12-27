<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Discount\FixedAmountDiscount;
use Kaboku\PaymentSchedule\Discount\PercentageDiscount;
use Kaboku\PaymentSchedule\Exception\CurrencyMismatch;
use Kaboku\PaymentSchedule\Exception\InvalidDiscountPercentage;
use Kaboku\PaymentSchedule\Exception\NegativeDiscountAmount;
use Kaboku\PaymentSchedule\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DiscountTest extends TestCase
{
    #[DataProvider('percentageDiscounts')]
    public function testPercentageAmountOff(int $basisPoints, int $base, int $expected): void
    {
        $amountOff = (new PercentageDiscount($basisPoints))->amountOff(self::usd($base));

        self::assertUsd($expected, $amountOff);
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function percentageDiscounts(): iterable
    {
        // No 50 % case: there the discount equals the remainder, so mixing them up would go unnoticed.
        yield '0 % takes nothing' => [0, 10000, 0];
        yield '10 %' => [1000, 10000, 1000];
        yield '12.5 % with half rounded up' => [1250, 1004, 126];
        yield '100 % takes everything' => [10000, 10001, 10001];
    }

    #[DataProvider('invalidPercentages')]
    public function testRejectsPercentageOutOfRange(int $basisPoints): void
    {
        try {
            new PercentageDiscount($basisPoints);
        } catch (InvalidDiscountPercentage $exception) {
            self::assertSame($basisPoints, $exception->basisPoints);

            return;
        }

        self::fail('Expected InvalidDiscountPercentage to be thrown');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidPercentages(): iterable
    {
        yield 'just below 0 %' => [-1];
        yield 'just above 100 %' => [10001];
    }

    #[DataProvider('fixedDiscounts')]
    public function testFixedAmountOff(int $discount, int $base, int $expected): void
    {
        $amountOff = (new FixedAmountDiscount(self::usd($discount)))->amountOff(self::usd($base));

        self::assertUsd($expected, $amountOff);
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function fixedDiscounts(): iterable
    {
        yield 'zero discount' => [0, 2000, 0];
        yield 'less than the base' => [500, 2000, 500];
        yield 'more than the base takes only the base' => [3000, 2000, 2000];
        yield 'nothing left to discount' => [500, 0, 0];
    }

    public function testRejectsNegativeFixedAmount(): void
    {
        $amount = self::usd(-1);

        try {
            new FixedAmountDiscount($amount);
        } catch (NegativeDiscountAmount $exception) {
            self::assertSame($amount, $exception->amount);

            return;
        }

        self::fail('Expected NegativeDiscountAmount to be thrown');
    }

    public function testFixedDiscountRejectsBaseInAnotherCurrency(): void
    {
        $discount = new FixedAmountDiscount(Money::ofMinor(500, new Currency('EUR')));

        try {
            $discount->amountOff(self::usd(2000));
        } catch (CurrencyMismatch $exception) {
            self::assertSame('USD', $exception->expected->code);
            self::assertSame('EUR', $exception->actual->code);

            return;
        }

        self::fail('Expected CurrencyMismatch to be thrown');
    }

    private static function usd(int $minorAmount): Money
    {
        return Money::ofMinor($minorAmount, new Currency('USD'));
    }

    private static function assertUsd(int $expectedMinorAmount, Money $actual): void
    {
        self::assertSame($expectedMinorAmount, $actual->minorAmount);
        self::assertSame('USD', $actual->currency->code);
    }
}
