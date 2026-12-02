<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

class BudgetStatusService
{
    public const STATUS_OK = 'ok';

    public const STATUS_WARNING = 'warning';

    public const STATUS_EXCEEDED = 'exceeded';

    public function __construct(
        private readonly ExpenseAnalyticsService $analytics,
    ) {}

    /**
     * Evaluate all category budgets for a user and month against actual SQL-aggregated spending.
     *
     * Status thresholds (evaluated via exact integer arithmetic):
     * - < 80%      => ok
     * - 80% - 100% => warning
     * - > 100%     => exceeded
     *
     * @return Collection<int, array{
     *     id: int,
     *     category_id: int,
     *     category_name: string,
     *     category_color: string,
     *     month: string,
     *     limit_minor: int,
     *     limit_formatted: string,
     *     limit_decimal: string,
     *     spent_minor: int,
     *     spent_formatted: string,
     *     remaining_minor: int,
     *     remaining_formatted: string,
     *     overspent_formatted: ?string,
     *     usage_percent: float,
     *     progress_percent: float,
     *     status: string,
     *     is_warning: bool,
     *     is_exceeded: bool,
     *     alert_message: ?string,
     * }>
     */
    public function forUserAndMonth(
        User|int $user,
        string $month,
        ?Collection $precomputedExpenseBreakdown = null,
    ): Collection {
        $userId = $user instanceof User ? $user->id : $user;
        $this->analytics->resolveMonthRange($month);

        $budgets = Budget::query()
            ->forUser($userId)
            ->forMonth($month)
            ->with('category:id,name,color')
            ->get();

        if ($budgets->isEmpty()) {
            return collect();
        }

        $spendingByCategory = ($precomputedExpenseBreakdown ?? $this->analytics
            ->monthlyCategoryBreakdown($userId, $month, TransactionType::Expense))
            ->keyBy('category_id');

        return $budgets
            ->map(function (Budget $budget) use ($spendingByCategory): array {
                $spentMinor = (int) ($spendingByCategory->get($budget->category_id)['total_minor'] ?? 0);
                $limitMinor = (int) $budget->limit_minor;

                $status = $this->resolveStatus($spentMinor, $limitMinor);
                $rawPercent = $limitMinor > 0 ? ($spentMinor / $limitMinor) * 100 : 0.0;
                $usagePercent = round($rawPercent, 1);

                // Keep displayed percentage distinct from 100.0 when strictly exceeded (>100%)
                if ($status === self::STATUS_EXCEEDED && $usagePercent <= 100.0) {
                    $usagePercent = 100.1;
                }

                // Keep displayed percentage strictly below 80.0 when under 80%
                if ($status === self::STATUS_OK && $usagePercent >= 80.0) {
                    $usagePercent = 79.9;
                }

                $remainingMinor = $limitMinor - $spentMinor;

                return [
                    'id' => $budget->id,
                    'category_id' => $budget->category_id,
                    'category_name' => $budget->category?->name ?? 'Ismeretlen kategória',
                    'category_color' => $budget->category?->color ?? '#64748b',
                    'month' => $budget->month,
                    'limit_minor' => $limitMinor,
                    'limit_formatted' => Money::formatMinor($limitMinor),
                    'limit_decimal' => Money::minorToDecimal($limitMinor),
                    'spent_minor' => $spentMinor,
                    'spent_formatted' => Money::formatMinor($spentMinor),
                    'remaining_minor' => $remainingMinor,
                    'remaining_formatted' => Money::formatMinor($remainingMinor),
                    'overspent_formatted' => $spentMinor > $limitMinor
                        ? Money::formatMinor($spentMinor - $limitMinor)
                        : null,
                    'usage_percent' => $usagePercent,
                    'progress_percent' => min(100.0, max(0.0, $usagePercent)),
                    'status' => $status,
                    'is_warning' => $status === self::STATUS_WARNING,
                    'is_exceeded' => $status === self::STATUS_EXCEEDED,
                    'alert_message' => $this->alertMessage($status),
                ];
            })
            ->sort(function (array $a, array $b): int {
                $byPercent = $b['usage_percent'] <=> $a['usage_percent'];

                return $byPercent !== 0
                    ? $byPercent
                    : strcmp($a['category_name'], $b['category_name']);
            })
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return array{
     *     total_count: int,
     *     ok_count: int,
     *     warning_count: int,
     *     exceeded_count: int,
     *     total_limit_minor: int,
     *     total_spent_minor: int,
     *     total_limit_formatted: string,
     *     total_spent_formatted: string,
     * }
     */
    public function summarize(Collection $items): array
    {
        $totalLimitMinor = (int) $items->sum('limit_minor');
        $totalSpentMinor = (int) $items->sum('spent_minor');

        return [
            'total_count' => $items->count(),
            'ok_count' => $items->where('status', self::STATUS_OK)->count(),
            'warning_count' => $items->where('status', self::STATUS_WARNING)->count(),
            'exceeded_count' => $items->where('status', self::STATUS_EXCEEDED)->count(),
            'total_limit_minor' => $totalLimitMinor,
            'total_spent_minor' => $totalSpentMinor,
            'total_limit_formatted' => Money::formatMinor($totalLimitMinor),
            'total_spent_formatted' => Money::formatMinor($totalSpentMinor),
        ];
    }

    private function resolveStatus(int $spentMinor, int $limitMinor): string
    {
        if ($limitMinor <= 0) {
            return $spentMinor > 0 ? self::STATUS_EXCEEDED : self::STATUS_OK;
        }

        if ($spentMinor > $limitMinor) {
            return self::STATUS_EXCEEDED;
        }

        // Exact integer cross-multiplication: (spent / limit) >= 0.80
        if (($spentMinor * 100) >= ($limitMinor * 80)) {
            return self::STATUS_WARNING;
        }

        return self::STATUS_OK;
    }

    private function alertMessage(string $status): ?string
    {
        return match ($status) {
            self::STATUS_EXCEEDED => 'Költségkeret túllépve!',
            self::STATUS_WARNING => 'Közel a havi keret határához',
            default => null,
        };
    }
}
