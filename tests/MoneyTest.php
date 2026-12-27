<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use Closure;
use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Exception\CurrencyMismatch;
use Kaboku\PaymentSchedule\Exception\InvalidPartCount;
use Kaboku\PaymentSchedule\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testZeroHasNoAmountAndKeepsCurrency(): void
    {
        self::assertMoney(0, 'EUR', Money::zero(new Currency('EUR')));
    }

    public function testEqualsRequiresSameAmountAndCurrency(): void
    {
        $money = self::usd(100);

        self::assertTrue($money->equals(self::usd(100)));
        self::assertFalse($money->equals(self::usd(101)));
        self::assertFalse($money->equals(self::eur(100)));
    }

    #[DataProvider('signs')]
    public function testSignPredicates(int $minorAmount, bool $negative, bool $zero, bool $positive): void
    {
        $money = self::usd($minorAmount);

        self::assertSame($negative, $money->isNegative());
        self::assertSame($zero, $money->isZero());
        self::assertSame($positive, $money->isPositive());
    }

    /**
     * @return iterable<string, array{int, bool, bool, bool}>
     */
    public static function signs(): iterable
    {
        yield 'negative' => [-1, true, false, false];
        yield 'zero' => [0, false, true, false];
        yield 'positive' => [1, false, false, true];
    }

    public function testAdd(): void
    {
        self::assertMoney(1250, 'USD', self::usd(1000)->add(self::usd(250)));
    }

    public function testSubtractCanGoBelowZero(): void
    {
        self::assertMoney(-150, 'USD', self::usd(100)->subtract(self::usd(250)));
    }

    public function testMinReturnsSmallerAmountRegardlessOfOrder(): void
    {
        self::assertMoney(100, 'USD', self::usd(100)->min(self::usd(200)));
        self::assertMoney(100, 'USD', self::usd(200)->min(self::usd(100)));
    }

    /**
     * @param Closure(Money, Money): Money $operation
     */
    #[DataProvider('binaryOperations')]
    public function testRejectsDifferentCurrency(Closure $operation): void
    {
        try {
            $operation(self::usd(100), self::eur(100));
        } catch (CurrencyMismatch $exception) {
            self::assertSame('USD', $exception->expected->code);
            self::assertSame('EUR', $exception->actual->code);

            return;
        }

        self::fail('Expected CurrencyMismatch to be thrown');
    }

    /**
     * @return iterable<string, array{Closure(Money, Money): Money}>
     */
    public static function binaryOperations(): iterable
    {
        yield 'add' => [static fn(Money $a, Money $b): Money => $a->add($b)];
        yield 'subtract' => [static fn(Money $a, Money $b): Money => $a->subtract($b)];
        yield 'min' => [static fn(Money $a, Money $b): Money => $a->min($b)];
    }

    #[DataProvider('percentages')]
    public function testPercentageRoundsHalfAwayFromZero(int $minorAmount, int $basisPoints, int $expected): void
    {
        self::assertMoney($expected, 'USD', self::usd($minorAmount)->percentage($basisPoints));
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function percentages(): iterable
    {
        yield 'exact' => [10000, 1250, 1250];
        yield '125.125 rounds down' => [1001, 1250, 125];
        yield '125.5 rounds up' => [1004, 1250, 126];
        yield 'just below half rounds down' => [1, 4999, 0];
        yield 'exactly half rounds up' => [1, 5000, 1];
        yield '-125.125 rounds towards zero' => [-1001, 1250, -125];
        yield '-125.5 rounds away from zero' => [-1004, 1250, -126];
        yield 'zero percent' => [1001, 0, 0];
        yield 'whole amount' => [1001, 10000, 1001];
    }

    /**
     * @param list<int> $expected
     */
    #[DataProvider('allocations')]
    public function testAllocateGivesRemainderToFirstParts(int $minorAmount, int $partCount, array $expected): void
    {
        $parts = self::usd($minorAmount)->allocate($partCount);

        self::assertSame($expected, array_map(static fn(Money $part): int => $part->minorAmount, $parts));
        self::assertSame($minorAmount, array_sum($expected), 'Parts must add up to the original amount');
    }

    /**
     * @return iterable<string, array{int, int, list<int>}>
     */
    public static function allocations(): iterable
    {
        yield 'even split' => [9000, 3, [3000, 3000, 3000]];
        yield 'remainder of one' => [10000, 3, [3334, 3333, 3333]];
        yield 'remainder of two' => [11, 3, [4, 4, 3]];
        yield 'single part' => [10000, 1, [10000]];
        yield 'more parts than minor units' => [2, 3, [1, 1, 0]];
        yield 'negative amount' => [-11, 3, [-4, -4, -3]];
    }

    public function testAllocateKeepsCurrency(): void
    {
        foreach (self::eur(100)->allocate(3) as $part) {
            self::assertSame('EUR', $part->currency->code);
        }
    }

    #[DataProvider('invalidPartCounts')]
    public function testAllocateRejectsInvalidPartCount(int $partCount): void
    {
        try {
            self::usd(100)->allocate($partCount);
        } catch (InvalidPartCount $exception) {
            self::assertSame($partCount, $exception->partCount);

            return;
        }

        self::fail('Expected InvalidPartCount to be thrown');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidPartCounts(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    private static function usd(int $minorAmount): Money
    {
        return Money::ofMinor($minorAmount, new Currency('USD'));
    }

    private static function eur(int $minorAmount): Money
    {
        return Money::ofMinor($minorAmount, new Currency('EUR'));
    }

    private static function assertMoney(int $expectedMinorAmount, string $expectedCurrency, Money $actual): void
    {
        self::assertSame($expectedMinorAmount, $actual->minorAmount);
        self::assertSame($expectedCurrency, $actual->currency->code);
    }
}
