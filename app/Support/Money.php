<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Immutable value object for exact monetary amounts stored in minor units (e.g. fillér / cents).
 *
 * Avoids IEEE-754 floating-point precision loss by using pure integer and string arithmetic.
 */
final readonly class Money
{
    public function __construct(public int $minor) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromMinor(int $minor): self
    {
        return new self($minor);
    }

    public static function fromMajor(int|string $amount): self
    {
        return new self(self::parseMajorToMinor($amount));
    }

    /**
     * Parse a major-unit integer or decimal string (e.g. "1250.50", "1250,50", "1250")
     * into minor units without using floating-point math.
     */
    public static function parseMajorToMinor(int|string $amount): int
    {
        if (is_int($amount)) {
            $maxMajor = intdiv(PHP_INT_MAX, 100);
            $minMajor = intdiv(PHP_INT_MIN, 100);

            if ($amount > $maxMajor || $amount < $minMajor) {
                throw new InvalidArgumentException('Az összeg meghaladja a tárolható tartományt.');
            }

            return $amount * 100;
        }

        $normalized = str_replace([' ', "\u{00A0}", "\u{202F}"], '', trim($amount));

        if ($normalized === '') {
            throw new InvalidArgumentException('Az összeg nem lehet üres.');
        }

        if (! preg_match('/^(?P<sign>[+-])?(?:(?P<whole>\d+)(?:[.,](?P<frac1>\d{1,2}))?|[.,](?P<frac2>\d{1,2}))$/', $normalized, $matches)) {
            throw new InvalidArgumentException('Érvénytelen pénzösszeg formátum (legfeljebb 2 tizedesjegy adható meg).');
        }

        $sign = ($matches['sign'] ?? '') === '-' ? -1 : 1;
        $rawWhole = ($matches['whole'] ?? '') !== '' ? $matches['whole'] : '0';
        $rawFraction = ($matches['frac1'] ?? '') !== '' ? $matches['frac1'] : ($matches['frac2'] ?? '');

        $wholeNormalized = ltrim($rawWhole, '0');
        $wholeNormalized = $wholeNormalized === '' ? '0' : $wholeNormalized;

        $wholeInt = (int) $wholeNormalized;

        if ((string) $wholeInt !== $wholeNormalized || $wholeInt > intdiv(PHP_INT_MAX - 99, 100)) {
            throw new InvalidArgumentException('Az összeg meghaladja a tárolható tartományt.');
        }

        $fractionInt = (int) str_pad($rawFraction, 2, '0', STR_PAD_RIGHT);

        return $sign * (($wholeInt * 100) + $fractionInt);
    }

    public static function formatMinor(int $minor, string $currency = 'Ft', bool $includeDecimals = true): string
    {
        return self::fromMinor($minor)->format($currency, $includeDecimals);
    }

    public static function minorToDecimal(int $minor, string $decimalSeparator = '.'): string
    {
        return self::fromMinor($minor)->toDecimalString($decimalSeparator);
    }

    public function add(self $other): self
    {
        return new self($this->minor + $other->minor);
    }

    public function subtract(self $other): self
    {
        return new self($this->minor - $other->minor);
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor;
    }

    public function isPositive(): bool
    {
        return $this->minor > 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function toDecimalString(string $decimalSeparator = '.'): string
    {
        [$prefix, $whole, $fraction] = $this->splitParts();

        return "{$prefix}{$whole}{$decimalSeparator}{$fraction}";
    }

    public function format(string $currency = 'Ft', bool $includeDecimals = true): string
    {
        [$prefix, $whole, $fraction] = $this->splitParts();

        $groupedWhole = strrev(implode(' ', str_split(strrev($whole), 3)));
        $formattedNumber = $includeDecimals
            ? "{$prefix}{$groupedWhole},{$fraction}"
            : "{$prefix}{$groupedWhole}";

        return $currency !== '' ? "{$formattedNumber} {$currency}" : $formattedNumber;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function splitParts(): array
    {
        $prefix = $this->minor < 0 ? '-' : '';
        $absMinor = $this->minor === PHP_INT_MIN
            ? substr((string) PHP_INT_MIN, 1)
            : (string) abs($this->minor);

        $padded = str_pad($absMinor, 3, '0', STR_PAD_LEFT);

        return [$prefix, substr($padded, 0, -2), substr($padded, -2)];
    }
}
