<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExpenseAnalyticsService
{
    /**
     * Calculate monthly income, expense, and net balance using SQL SUM + GROUP BY
     * with a range filter on (user_id, date) to leverage idx_transactions_user_date.
     *
     * @return array{
     *     month: string,
     *     income_minor: int,
     *     expense_minor: int,
     *     balance_minor: int,
     *     income_formatted: string,
     *     expense_formatted: string,
     *     balance_formatted: string,
     * }
     */
    public function monthlySummary(User|int $user, string $month): array
    {
        $summary = $this->monthlySummaryWithCounts($user, $month);

        unset($summary['income_count'], $summary['expense_count'], $summary['transaction_count']);

        return $summary;
    }

    /**
     * Calculate monthly income, expense, net balance, and per-type transaction counts
     * in a single SQL aggregation query.
     *
     * @return array{
     *     month: string,
     *     income_minor: int,
     *     expense_minor: int,
     *     balance_minor: int,
     *     income_formatted: string,
     *     expense_formatted: string,
     *     balance_formatted: string,
     *     income_count: int,
     *     expense_count: int,
     *     transaction_count: int,
     * }
     */
    public function monthlySummaryWithCounts(User|int $user, string $month): array
    {
        $userId = $user instanceof User ? $user->id : $user;
        [$start, $end] = $this->resolveMonthRange($month);

        $rows = DB::table('transactions')
            ->selectRaw('type, SUM(amount_minor) as total_minor, COUNT(*) as tx_count')
            ->where('user_id', $userId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $incomeRow = $rows->get(TransactionType::Income->value);
        $expenseRow = $rows->get(TransactionType::Expense->value);

        $incomeMinor = (int) ($incomeRow->total_minor ?? 0);
        $expenseMinor = (int) ($expenseRow->total_minor ?? 0);
        $balanceMinor = $incomeMinor - $expenseMinor;
        $incomeCount = (int) ($incomeRow->tx_count ?? 0);
        $expenseCount = (int) ($expenseRow->tx_count ?? 0);

        return [
            'month' => $month,
            'income_minor' => $incomeMinor,
            'expense_minor' => $expenseMinor,
            'balance_minor' => $balanceMinor,
            'income_formatted' => Money::formatMinor($incomeMinor),
            'expense_formatted' => Money::formatMinor($expenseMinor),
            'balance_formatted' => Money::formatMinor($balanceMinor),
            'income_count' => $incomeCount,
            'expense_count' => $expenseCount,
            'transaction_count' => $incomeCount + $expenseCount,
        ];
    }

    /**
     * Aggregate monthly transactions grouped by category in SQL.
     *
     * @return Collection<int, array{
     *     category_id: int,
     *     category_name: string,
     *     category_color: string,
     *     total_minor: int,
     *     total_formatted: string,
     *     share_percent: float,
     * }>
     */
    public function monthlyCategoryBreakdown(
        User|int $user,
        string $month,
        TransactionType|string $type = TransactionType::Expense,
    ): Collection {
        $userId = $user instanceof User ? $user->id : $user;
        $typeValue = $type instanceof TransactionType ? $type->value : $type;
        [$start, $end] = $this->resolveMonthRange($month);

        $rows = DB::table('transactions')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->select([
                'transactions.category_id',
                'categories.name as category_name',
                'categories.color as category_color',
            ])
            ->selectRaw('SUM(transactions.amount_minor) as total_minor')
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', $typeValue)
            ->whereBetween('transactions.date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('transactions.category_id', 'categories.name', 'categories.color')
            ->orderByDesc('total_minor')
            ->get();

        $grandTotalMinor = $rows->sum(fn (object $row): int => (int) $row->total_minor);

        return $rows->map(function (object $row) use ($grandTotalMinor): array {
            $totalMinor = (int) $row->total_minor;

            return [
                'category_id' => (int) $row->category_id,
                'category_name' => (string) $row->category_name,
                'category_color' => (string) $row->category_color,
                'total_minor' => $totalMinor,
                'total_formatted' => Money::formatMinor($totalMinor),
                'share_percent' => $grandTotalMinor > 0
                    ? round(($totalMinor / $grandTotalMinor) * 100, 1)
                    : 0.0,
            ];
        })->values();
    }

    /**
     * Build a complete 12-month series (income vs. expense) ending at $endMonth,
     * filling empty months with 0 and using driver-compatible SQL date grouping.
     *
     * @return Collection<int, array{
     *     month: string,
     *     income_minor: int,
     *     expense_minor: int,
     *     balance_minor: int,
     *     income_formatted: string,
     *     expense_formatted: string,
     *     balance_formatted: string,
     * }>
     */
    public function yearlyTrend(User|int $user, string $endMonth): Collection
    {
        $userId = $user instanceof User ? $user->id : $user;
        [$endMonthStart, $endDate] = $this->resolveMonthRange($endMonth);
        $startDate = $endMonthStart->copy()->subMonthsNoOverflow(11)->startOfMonth();

        $monthExpr = $this->monthExpression('date');

        $rows = DB::table('transactions')
            ->selectRaw("{$monthExpr} as month, type, SUM(amount_minor) as total_minor")
            ->where('user_id', $userId)
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupByRaw("{$monthExpr}, type")
            ->orderBy('month')
            ->get();

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(string) $row->month][(string) $row->type] = (int) $row->total_minor;
        }

        $series = collect();

        for ($offset = 0; $offset < 12; $offset++) {
            $monthKey = $startDate->copy()->addMonthsNoOverflow($offset)->format('Y-m');
            $incomeMinor = $indexed[$monthKey][TransactionType::Income->value] ?? 0;
            $expenseMinor = $indexed[$monthKey][TransactionType::Expense->value] ?? 0;
            $balanceMinor = $incomeMinor - $expenseMinor;

            $series->push([
                'month' => $monthKey,
                'income_minor' => $incomeMinor,
                'expense_minor' => $expenseMinor,
                'balance_minor' => $balanceMinor,
                'income_formatted' => Money::formatMinor($incomeMinor),
                'expense_formatted' => Money::formatMinor($expenseMinor),
                'balance_formatted' => Money::formatMinor($balanceMinor),
            ]);
        }

        return $series;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveMonthRange(string $month): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new InvalidArgumentException('Érvénytelen hónap formátum (elvárt: ÉÉÉÉ-HH).');
        }

        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return [$start, $end];
    }

    private function monthExpression(string $column = 'date'): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }
}
