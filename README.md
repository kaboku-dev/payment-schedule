# Payment Schedule

A small PHP library that splits a price into installments. It applies discounts, divides the total without losing a cent, and calculates the due dates.

Requires PHP 8.3 or later. No runtime dependencies.

## Usage

```php
use Kaboku\PaymentSchedule\Currency;
use Kaboku\PaymentSchedule\Discount\FixedAmountDiscount;
use Kaboku\PaymentSchedule\Discount\PercentageDiscount;
use Kaboku\PaymentSchedule\Frequency;
use Kaboku\PaymentSchedule\Money;
use Kaboku\PaymentSchedule\PaymentScheduleGenerator;

$usd = new Currency('USD');

$schedule = (new PaymentScheduleGenerator())->generate(
    price: Money::ofMinor(99900, $usd), // $999.00
    discounts: [
        new PercentageDiscount(1250), // 12.5%
        new FixedAmountDiscount(Money::ofMinor(5000, $usd)), // $50.00
    ],
    installmentCount: 3,
    firstDueDate: new DateTimeImmutable('2028-01-31'),
    frequency: Frequency::Monthly,
);

echo "Total: {$schedule->total->minorAmount}\n";

foreach ($schedule as $installment) {
    printf(
        "%d. %s: %d\n",
        $installment->number,
        $installment->dueDate->format('Y-m-d'),
        $installment->amount->minorAmount,
    );
}
```

Output, in cents:

```
Total: 82412
1. 2028-01-31: 27471
2. 2028-02-29: 27471
3. 2028-03-31: 27470
```

## Design decisions

- **Money is an integer number of minor units** (cents for USD). There are no floats anywhere. Combining amounts in different currencies throws an exception.
- **Percentages are integers in basis points:** 1250 is 12.5%. The result is rounded to the nearest minor unit, with halves rounded away from zero.
- **Arithmetic overflow is not checked:** amounts are assumed to stay well within the 64-bit integer range.
- **The remainder goes to the first installments:** 10000 split into 3 is 3334, 3333, 3333. The installments always add up to the total.
- **Discounts apply one after another, in the given order,** each to what the previous one left. The order matters: for a $100 price, 10% and then $10 off gives $80, while $10 and then 10% off gives $81. A fixed discount never takes more than what is left.
- **A price discounted to zero gives an empty schedule,** not an error.
- **Due dates are counted from the first date, not from the previous one.** A day missing from a shorter month becomes its last day, and later dates are not affected: January 31, February 29, March 31.
- **The first due date is always passed in.** The library never reads the current time.
- **Invalid input throws a specific exception.** All of them implement `PaymentScheduleException` and expose the details as readonly properties, such as `CurrencyMismatch::$expected` and `$actual`.

## Tests and static analysis

```
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
```

PHPStan runs at its maximum level on both `src` and `tests`.

## Use of AI

Claude Code wrote the tests (which I reviewed one by one), reviewed my code and helped with the exception classes. The design and the main code are mine.

## License

[MIT](LICENSE)
