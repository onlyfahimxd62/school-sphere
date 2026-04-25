<?php

declare(strict_types=1);

namespace App\Support\Money;

use InvalidArgumentException;

/**
 * Minimal value object for monetary amounts. Stores values as integer
 * minor units (paisa for BDT, cents for USD, etc.) to avoid float drift.
 *
 * This intentionally does not use brick/money or moneyphp/money to keep
 * cPanel composer footprint small. If multi-currency math grows complex,
 * swap implementation behind this class.
 */
final readonly class Money
{
    public function __construct(
        public int $amountMinor,
        public string $currency = 'BDT',
    ) {
        if ($amountMinor < PHP_INT_MIN || $amountMinor > PHP_INT_MAX) {
            throw new InvalidArgumentException('Amount out of range.');
        }
    }

    public static function fromMajor(float|string $major, string $currency = 'BDT'): self
    {
        $bcCurrency = strtoupper($currency);
        $minor = (int) round(((float) $major) * 100);

        return new self($minor, $bcCurrency);
    }

    public function toMajor(): float
    {
        return $this->amountMinor / 100;
    }

    public function plus(Money $other): Money
    {
        $this->assertSameCurrency($other);

        return new self($this->amountMinor + $other->amountMinor, $this->currency);
    }

    public function minus(Money $other): Money
    {
        $this->assertSameCurrency($other);

        return new self($this->amountMinor - $other->amountMinor, $this->currency);
    }

    public function isPositive(): bool
    {
        return $this->amountMinor > 0;
    }

    public function isZero(): bool
    {
        return $this->amountMinor === 0;
    }

    public function isNegative(): bool
    {
        return $this->amountMinor < 0;
    }

    public function format(): string
    {
        return number_format($this->toMajor(), 2) . ' ' . $this->currency;
    }

    private function assertSameCurrency(Money $other): void
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException(sprintf(
                'Currency mismatch: %s vs %s',
                $this->currency,
                $other->currency,
            ));
        }
    }
}
