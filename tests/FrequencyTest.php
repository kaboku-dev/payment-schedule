<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Kaboku\PaymentSchedule\Exception\NegativeInstallmentIndex;
use Kaboku\PaymentSchedule\Frequency;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FrequencyTest extends TestCase
{
    #[DataProvider('dueDates')]
    public function testDueDate(Frequency $frequency, string $first, int $index, string $expected): void
    {
        $dueDate = $frequency->dueDate(new DateTimeImmutable($first), $index);

        self::assertSame($expected, $dueDate->format('Y-m-d'));
    }

    /**
     * @return iterable<string, array{Frequency, string, int, string}>
     */
    public static function dueDates(): iterable
    {
        yield 'index 0 is the first date' => [Frequency::Monthly, '2027-01-31', 0, '2027-01-31'];

        yield 'monthly: clamped to February' => [Frequency::Monthly, '2027-01-31', 1, '2027-02-28'];
        yield 'monthly: clamped to leap February' => [Frequency::Monthly, '2028-01-31', 1, '2028-02-29'];
        yield 'monthly: day restored after February' => [Frequency::Monthly, '2028-01-31', 2, '2028-03-31'];
        yield 'monthly: clamped to 30 days' => [Frequency::Monthly, '2028-01-31', 3, '2028-04-30'];
        yield 'monthly: into December' => [Frequency::Monthly, '2027-11-15', 1, '2027-12-15'];
        yield 'monthly: over the year end' => [Frequency::Monthly, '2027-12-15', 1, '2028-01-15'];
        yield 'monthly: more than a year ahead' => [Frequency::Monthly, '2027-11-15', 14, '2029-01-15'];

        yield 'quarterly: clamped to February' => [Frequency::Quarterly, '2026-11-30', 1, '2027-02-28'];
        yield 'quarterly: clamped to leap February' => [Frequency::Quarterly, '2027-11-30', 1, '2028-02-29'];
        yield 'quarterly: day restored after February' => [Frequency::Quarterly, '2027-11-30', 2, '2028-05-30'];

        yield 'semi-annually: clamped to leap February' => [Frequency::SemiAnnually, '2027-08-31', 1, '2028-02-29'];

        yield 'annually: leap day in a common year' => [Frequency::Annually, '2028-02-29', 1, '2029-02-28'];
        yield 'annually: leap day restored' => [Frequency::Annually, '2028-02-29', 4, '2032-02-29'];
    }

    public function testDueDateKeepsTimeAndTimezone(): void
    {
        $first = new DateTimeImmutable('2027-01-31 14:30:15', new DateTimeZone('America/New_York'));

        self::assertSame(
            '2027-02-28 14:30:15 America/New_York',
            Frequency::Monthly->dueDate($first, 1)->format('Y-m-d H:i:s e'),
        );
    }

    public function testDueDateRejectsNegativeIndex(): void
    {
        try {
            Frequency::Monthly->dueDate(new DateTimeImmutable('2027-01-31'), -1);
        } catch (NegativeInstallmentIndex $exception) {
            self::assertSame(-1, $exception->index);

            return;
        }

        self::fail('Expected NegativeInstallmentIndex to be thrown');
    }
}
