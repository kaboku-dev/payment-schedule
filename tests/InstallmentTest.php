<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use DateTimeImmutable;
use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Exception\InvalidInstallmentNumber;
use Kaboku\PaymentSchedule\Exception\NonPositiveInstallmentAmount;
use Kaboku\PaymentSchedule\Installment;
use Kaboku\PaymentSchedule\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InstallmentTest extends TestCase
{
    public function testAcceptsSmallestNumberAndAmount(): void
    {
        $dueDate = new DateTimeImmutable('2027-01-31');
        $amount = self::usd(1);

        $installment = new Installment(1, $dueDate, $amount);

        self::assertSame(1, $installment->number);
        self::assertSame($dueDate, $installment->dueDate);
        self::assertSame($amount, $installment->amount);
    }

    #[DataProvider('invalidNumbers')]
    public function testRejectsNumberBelowOne(int $number): void
    {
        try {
            new Installment($number, new DateTimeImmutable('2027-01-31'), self::usd(100));
        } catch (InvalidInstallmentNumber $exception) {
            self::assertSame($number, $exception->number);

            return;
        }

        self::fail('Expected InvalidInstallmentNumber to be thrown');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidNumbers(): iterable
    {
        yield 'zero-based number' => [0];
        yield 'negative' => [-1];
    }

    #[DataProvider('nonPositiveAmounts')]
    public function testRejectsNonPositiveAmount(int $minorAmount): void
    {
        $amount = self::usd($minorAmount);

        try {
            new Installment(1, new DateTimeImmutable('2027-01-31'), $amount);
        } catch (NonPositiveInstallmentAmount $exception) {
            self::assertSame($amount, $exception->amount);

            return;
        }

        self::fail('Expected NonPositiveInstallmentAmount to be thrown');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function nonPositiveAmounts(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    private static function usd(int $minorAmount): Money
    {
        return Money::ofMinor($minorAmount, new Currency('USD'));
    }
}
