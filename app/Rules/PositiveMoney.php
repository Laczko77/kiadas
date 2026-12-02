<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class PositiveMoney implements ValidationRule
{
    public function __construct(
        private readonly string $fieldLabel = 'összeg',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail("A(z) {$this->fieldLabel} formátuma érvénytelen.");

            return;
        }

        try {
            $minor = Money::parseMajorToMinor($value);
        } catch (InvalidArgumentException $exception) {
            $fail($exception->getMessage());

            return;
        }

        if ($minor <= 0) {
            $fail("A(z) {$this->fieldLabel} értékének 0-nál nagyobbnak kell lennie.");
        }
    }
}
