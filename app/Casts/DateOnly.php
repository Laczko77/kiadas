<?php

namespace App\Casts;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Stores DATE columns strictly as 'Y-m-d' strings across MySQL and SQLite,
 * while hydrating them as Carbon instances at start-of-day.
 *
 * @implements CastsAttributes<Carbon, CarbonInterface|string>
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        return Carbon::parse((string) $value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value)) {
            return Carbon::parse($value)->format('Y-m-d');
        }

        throw new InvalidArgumentException("The [{$key}] attribute must be a valid date string or Carbon instance.");
    }
}
