<?php

declare(strict_types=1);

namespace DukkanStack\Shared\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;
use OverflowException;
use Stringable;

final readonly class Money implements JsonSerializable, Stringable
{
    public function __construct(
        public int $amount,
        public string $currency = 'EGP',
    ) {
        if ($this->amount < 0) {
            throw new InvalidArgumentException('Money amount cannot be negative.');
        }

        if (preg_match('/^[A-Z]{3}$/', $this->currency) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Invalid ISO-4217 currency code [%s]. Expected 3 uppercase ASCII letters.',
                $this->currency,
            ));
        }
    }

    /**
     * Create a zero-valued Money instance for the given currency.
     */
    public static function zero(string $currency = 'EGP'): self
    {
        return new self(0, $currency);
    }

    /**
     * Add another Money value of the same currency.
     */
    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        if ($other->amount > PHP_INT_MAX - $this->amount) {
            throw new OverflowException('Money addition exceeded maximum integer bounds.');
        }

        return new self($this->amount + $other->amount, $this->currency);
    }

    /**
     * Subtract another Money value of the same currency without going negative.
     */
    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        if ($this->amount < $other->amount) {
            throw new InvalidArgumentException('Cannot subtract a larger Money amount resulting in a negative balance.');
        }

        return new self($this->amount - $other->amount, $this->currency);
    }

    /**
     * Multiply the minor unit amount by a non-negative factor using half-up rounding.
     */
    public function multiply(int|float $multiplier): self
    {
        if (is_float($multiplier) && ! is_finite($multiplier)) {
            throw new InvalidArgumentException('Multiplier must be a finite number.');
        }

        if ($multiplier < 0) {
            throw new InvalidArgumentException('Multiplier cannot be negative.');
        }

        $product = (float) $this->amount * (float) $multiplier;

        if ($product >= (float) PHP_INT_MAX) {
            throw new OverflowException('Money multiplication exceeded maximum integer bounds.');
        }

        return new self(
            (int) round($product, 0, PHP_ROUND_HALF_UP),
            $this->currency,
        );
    }

    /**
     * Determine whether another Money instance has the exact same amount and currency.
     */
    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    /**
     * Determine whether the monetary amount is zero.
     */
    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    /**
     * Format the minor-unit amount as a human-readable currency string (e.g., "1,234.56 EGP").
     */
    public function format(): string
    {
        $major = (string) intdiv($this->amount, 100);
        $minor = str_pad((string) ($this->amount % 100), 2, '0', STR_PAD_LEFT);
        $formattedMajor = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $major);

        return sprintf('%s.%s %s', $formattedMajor, $minor, $this->currency);
    }

    /**
     * Format the monetary value using localized currency labels (e.g. "1,234.56 ج.م" in Arabic).
     */
    public function formatLocalized(?string $locale = null): string
    {
        $resolvedLocale = $locale ?? (function_exists('app') && app()->bound('translator') ? app()->getLocale() : 'en');

        $major = (string) intdiv($this->amount, 100);
        $minor = str_pad((string) ($this->amount % 100), 2, '0', STR_PAD_LEFT);
        $formattedMajor = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $major);

        if (str_starts_with(strtolower($resolvedLocale), 'ar') && $this->currency === 'EGP') {
            return sprintf('%s.%s ج.م', $formattedMajor, $minor);
        }

        return sprintf('%s.%s %s', $formattedMajor, $minor, $this->currency);
    }

    public function __toString(): string
    {
        return $this->format();
    }

    /**
     * @return array{amount: int, currency: string, formatted: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'formatted' => $this->format(),
        ];
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException(sprintf(
                'Currency mismatch: cannot operate on [%s] and [%s].',
                $this->currency,
                $other->currency,
            ));
        }
    }
}
