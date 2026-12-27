<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use DateTimeImmutable;
use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Exception\CurrencyMismatch;
use Kaboku\PaymentSchedule\Exception\InstallmentsTotalMismatch;
use Kaboku\PaymentSchedule\Installment;
use Kaboku\PaymentSchedule\Money;
use Kaboku\PaymentSchedule\PaymentSchedule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentScheduleTest extends TestCase
{
    public function testCountsAndIteratesInstallmentsInOrder(): void
    {
        $first = self::installment(1, 200);
        $second = self::installment(2, 100);

        $schedule = new PaymentSchedule(self::money(300), [$first, $second]);

        self::assertCount(2, $schedule);
        self::assertSame([$first, $second], iterator_to_array($schedule));
    }

    public function testAllowsEmptyScheduleForZeroTotal(): void
    {
        $schedule = new PaymentSchedule(self::money(0), []);

        self::assertCount(0, $schedule);
    }

    /**
     * @param list<int> $installmentAmounts
     */
    #[DataProvider('mismatchedAmounts')]
    public function testRejectsInstallmentsNotAddingUpToTotal(
        int $totalAmount,
        array $installmentAmounts,
        int $actualSum
    ): void {
        $total = self::money($totalAmount);
        $installments = [];
        foreach ($installmentAmounts as $index => $amount) {
            $installments[] = self::installment($index + 1, $amount);
        }

        try {
            new PaymentSchedule($total, $installments);
        } catch (InstallmentsTotalMismatch $exception) {
            self::assertSame($total, $exception->expected);
            self::assertSame($actualSum, $exception->actual->minorAmount);

            return;
        }

        self::fail('Expected InstallmentsTotalMismatch to be thrown');
    }

    /**
     * @return iterable<string, array{int, list<int>, int}>
     */
    public static function mismatchedAmounts(): iterable
    {
        yield 'one unit short' => [300, [200, 99], 299];
        yield 'one unit over' => [300, [200, 101], 301];
        yield 'no installments for non-zero total' => [300, [], 0];
        yield 'installments for zero total' => [0, [1], 1];
    }

    public function testRejectsInstallmentInAnotherCurrency(): void
    {
        $installments = [
            self::installment(1, 200),
            self::installment(2, 100, 'EUR'),
        ];

        try {
            new PaymentSchedule(self::money(300), $installments);
        } catch (CurrencyMismatch $exception) {
            self::assertSame('USD', $exception->expected->code);
            self::assertSame('EUR', $exception->actual->code);

            return;
        }

        self::fail('Expected CurrencyMismatch to be thrown');
    }

    private static function installment(int $number, int $minorAmount, string $currencyCode = 'USD'): Installment
    {
        return new Installment(
            $number,
            new DateTimeImmutable('2027-01-31'),
            self::money($minorAmount, $currencyCode)
        );
    }

    private static function money(int $minorAmount, string $currencyCode = 'USD'): Money
    {
        return Money::ofMinor($minorAmount, new Currency($currencyCode));
    }
}
