<?php

use App\Support\Money;

test('parses major integer and string inputs into minor units accurately', function (int|string $input, int $expectedMinor) {
    expect(Money::parseMajorToMinor($input))->toBe($expectedMinor)
        ->and(Money::fromMajor($input)->minor)->toBe($expectedMinor);
})->with([
    'integer major' => [1250, 125000],
    'string integer' => ['1250', 125000],
    'dot decimal' => ['1250.50', 125050],
    'comma decimal' => ['1250,50', 125050],
    'single decimal digit' => ['1250.5', 125050],
    'comma single decimal digit' => ['1250,5', 125050],
    'spaces in thousands' => ['1 250,50', 125050],
    'non-breaking spaces' => ["1\u{00A0}250.05", 125005],
    'leading dot decimal' => ['.50', 50],
    'leading comma decimal' => [',05', 5],
    'leading zeros' => ['0019.99', 1999],
    'zero' => ['0', 0],
    'negative string' => ['-1250.50', -125050],
    'negative integer' => [-42, -4200],
    'float precision trap 19.99' => ['19.99', 1999],
    'float precision trap 100.10' => ['100.10', 10010],
]);

test('avoids IEEE-754 floating-point drift in arithmetic', function () {
    $a = Money::fromMajor('0.10');
    $b = Money::fromMajor('0.20');
    $sum = $a->add($b);

    expect($sum->minor)->toBe(30)
        ->and($sum->toDecimalString())->toBe('0.30')
        ->and($sum->format())->toBe('0,30 Ft');

    // Classic float trap: (int)((0.1 + 0.7) * 100) === 79 in IEEE-754
    $trap = Money::fromMajor('0.1')->add(Money::fromMajor('0.7'));
    expect($trap->minor)->toBe(80)
        ->and($trap->toDecimalString())->toBe('0.80');

    // Subtraction
    $diff = Money::fromMajor('1000.00')->subtract(Money::fromMajor('19.99'));
    expect($diff->minor)->toBe(98001)
        ->and($diff->toDecimalString())->toBe('980.01');
});

test('formats minor units for display and CSV export without floats', function (int $minor, string $expectedFormatted, string $expectedDecimal) {
    $money = Money::fromMinor($minor);

    expect($money->format())->toBe($expectedFormatted)
        ->and(Money::formatMinor($minor))->toBe($expectedFormatted)
        ->and($money->toDecimalString())->toBe($expectedDecimal)
        ->and(Money::minorToDecimal($minor))->toBe($expectedDecimal);
})->with([
    'standard amount' => [125000, '1 250,00 Ft', '1250.00'],
    'large amount' => [123456789, '1 234 567,89 Ft', '1234567.89'],
    'single digit minor' => [5, '0,05 Ft', '0.05'],
    'zero' => [0, '0,00 Ft', '0.00'],
    'negative amount' => [-125005, '-1 250,05 Ft', '-1250.05'],
    'negative sub-unit' => [-5, '-0,05 Ft', '-0.05'],
]);

test('formats without decimals or currency when requested', function () {
    expect(Money::fromMinor(125000)->format('Ft', false))->toBe('1 250 Ft')
        ->and(Money::fromMinor(125050)->format('', true))->toBe('1 250,50')
        ->and(Money::fromMinor(125050)->toDecimalString(','))->toBe('1250,50');
});

test('helper predicates and equality work accurately', function () {
    expect(Money::zero()->isZero())->toBeTrue()
        ->and(Money::fromMinor(1)->isPositive())->toBeTrue()
        ->and(Money::fromMinor(-1)->isNegative())->toBeTrue()
        ->and(Money::fromMinor(1999)->equals(Money::fromMajor('19.99')))->toBeTrue()
        ->and(Money::fromMinor(1999)->equals(Money::fromMinor(2000)))->toBeFalse();
});

test('rejects invalid or overflowing money inputs', function (int|string $invalidInput) {
    expect(fn () => Money::parseMajorToMinor($invalidInput))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'empty string' => [''],
    'whitespace only' => ['   '],
    'alphabetic' => ['abc'],
    'currency text mixed' => ['1250 Ft'],
    'more than two decimals' => ['19.999'],
    'multiple decimal dots' => ['1.234.56'],
    'mixed separators' => ['1,234.56'],
    'only dot' => ['.'],
    'only minus' => ['-'],
    'overflow string' => ['999999999999999999999'],
    'overflow integer' => [PHP_INT_MAX],
]);
