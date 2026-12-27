<?php

declare(strict_types=1);

namespace Kaboku\PaymentSchedule;

use Kaboku\PaymentSchedule\Exception\CurrencyMismatch;
use Kaboku\PaymentSchedule\Exception\InvalidPartCount;

final readonly class Money
{
    public const int BASIS_POINTS_PER_WHOLE = 10_000;

    private function __construct(
        public int $minorAmount,
        public Currency $currency
    ) {}

    public static function ofMinor(int $minorAmount, Currency $currency): self
    {
        return new self($minorAmount, $currency);
    }

    public static function zero(Currency $currency): self
    {
        return new self(0, $currency);
    }

    public function equals(self $other): bool
    {
        return $this->currency->equals($other->currency) &&
            $this->minorAmount === $other->minorAmount;
    }

    public function isZero(): bool
    {
        return $this->minorAmount === 0;
    }

    public function isPositive(): bool
    {
        return $this->minorAmount > 0;
    }

    public function isNegative(): bool
    {
        return $this->minorAmount < 0;
    }

    private function assertSameCurrency(self $other): void
    {
        if (!$this->currency->equals($other->currency)) {
            throw new CurrencyMismatch($this->currency, $other->currency);
        }
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::ofMinor(
            $this->minorAmount + $other->minorAmount,
            $this->currency
        );
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::ofMinor(
            $this->minorAmount - $other->minorAmount,
            $this->currency
        );
    }

    public function percentage(int $basisPoints): self
    {
        $product = $this->minorAmount * $basisPoints;
        $rounded = intdiv(
            abs($product) + intdiv(self::BASIS_POINTS_PER_WHOLE, 2),
            self::BASIS_POINTS_PER_WHOLE,
        );

        return self::ofMinor(
            $product < 0 ? -$rounded : $rounded,
            $this->currency
        );
    }

    /**
     * @return list<self>
     */
    public function allocate(int $partCount): array
    {
        if ($partCount < 1) {
            throw new InvalidPartCount($partCount);
        }

        $baseAmount = intdiv($this->minorAmount, $partCount);
        $remainder = $this->minorAmount % $partCount;
        $unit = $remainder < 0 ? -1 : 1;

        $result = [];
        for ($i = 0; $i < $partCount; ++$i) {
            $amount = $baseAmount;
            if ($remainder !== 0) {
                $amount += $unit;
                $remainder -= $unit;
            }
            $result[] = self::ofMinor($amount, $this->currency);
        }

        return $result;
    }

    public function min(self $other): self
    {
        $this->assertSameCurrency($other);

        return $this->minorAmount < $other->minorAmount ? $this : $other;
    }
}
