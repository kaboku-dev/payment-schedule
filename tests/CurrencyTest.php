<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule\Tests;

use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Exception\InvalidCurrencyCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function testKeepsValidCode(): void
    {
        self::assertSame('USD', (new Currency('USD'))->code);
    }

    #[DataProvider('invalidCodes')]
    public function testRejectsInvalidCode(string $code): void
    {
        try {
            new Currency($code);
        } catch (InvalidCurrencyCode $exception) {
            self::assertSame($code, $exception->currencyCode);

            return;
        }

        self::fail('Expected InvalidCurrencyCode to be thrown');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'empty' => [''];
        yield 'lowercase' => ['usd'];
        yield 'one lowercase letter' => ['USd'];
        yield 'too short' => ['US'];
        yield 'too long' => ['USDT'];
        yield 'digit' => ['US1'];
        yield 'leading space' => [' USD'];
        yield 'trailing newline' => ["USD\n"];
    }

    public function testEqualsComparesByCode(): void
    {
        $usd = new Currency('USD');

        self::assertTrue($usd->equals(new Currency('USD')));
        self::assertFalse($usd->equals(new Currency('EUR')));
    }
}
