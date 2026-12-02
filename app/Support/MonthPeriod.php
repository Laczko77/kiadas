<?php

namespace App\Support;

use Carbon\Carbon;

final class MonthPeriod
{
    public const REGEX = '/^(19\d{2}|20\d{2}|2100)-(0[1-9]|1[0-2])$/';

    /**
     * @var array<int, string>
     */
    private const HUNGARIAN_MONTHS = [
        1 => 'január',
        2 => 'február',
        3 => 'március',
        4 => 'április',
        5 => 'május',
        6 => 'június',
        7 => 'július',
        8 => 'augusztus',
        9 => 'szeptember',
        10 => 'október',
        11 => 'november',
        12 => 'december',
    ];

    public static function resolve(mixed $rawMonth): string
    {
        if (is_string($rawMonth) && preg_match(self::REGEX, $rawMonth) === 1) {
            return $rawMonth;
        }

        return now()->format('Y-m');
    }

    public static function formatHungarian(Carbon $date): string
    {
        $monthName = self::HUNGARIAN_MONTHS[$date->month] ?? $date->format('m');

        return "{$date->year}. {$monthName}";
    }

    /**
     * @return array{
     *     month: string,
     *     label: string,
     *     previous_month: string,
     *     previous_label: string,
     *     next_month: string,
     *     current_month: string,
     *     date_from: string,
     *     date_to: string,
     *     is_current_month: bool,
     * }
     */
    public static function metadata(string $month): array
    {
        $monthStart = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $previousStart = $monthStart->copy()->subMonthNoOverflow();
        $nextStart = $monthStart->copy()->addMonthNoOverflow();
        $currentMonth = now()->format('Y-m');

        return [
            'month' => $month,
            'label' => self::formatHungarian($monthStart),
            'previous_month' => $previousStart->format('Y-m'),
            'previous_label' => self::formatHungarian($previousStart),
            'next_month' => $nextStart->format('Y-m'),
            'current_month' => $currentMonth,
            'date_from' => $monthStart->toDateString(),
            'date_to' => $monthEnd->toDateString(),
            'is_current_month' => $month === $currentMonth,
        ];
    }
}
