<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Services\ExpenseAnalyticsService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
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

    public function __invoke(Request $request, ExpenseAnalyticsService $analytics): Response
    {
        $user = $request->user();
        $month = $this->resolveMonth($request->query('month'));
        [$monthStart, $monthEnd] = $analytics->resolveMonthRange($month);

        $summary = $analytics->monthlySummary($user, $month);
        $categoryBreakdown = $analytics->monthlyCategoryBreakdown($user, $month, TransactionType::Expense)->values()->all();
        $yearlyTrend = $analytics->yearlyTrend($user, $month)->values();

        $previousEntry = $yearlyTrend->get(10);
        $previousIncomeMinor = (int) ($previousEntry['income_minor'] ?? 0);
        $previousExpenseMinor = (int) ($previousEntry['expense_minor'] ?? 0);
        $previousBalanceMinor = (int) ($previousEntry['balance_minor'] ?? 0);

        $incomeDeltaMinor = $summary['income_minor'] - $previousIncomeMinor;
        $expenseDeltaMinor = $summary['expense_minor'] - $previousExpenseMinor;
        $balanceDeltaMinor = $summary['balance_minor'] - $previousBalanceMinor;

        $yearlyIncomeMinor = (int) $yearlyTrend->sum('income_minor');
        $yearlyExpenseMinor = (int) $yearlyTrend->sum('expense_minor');
        $yearlyBalanceMinor = $yearlyIncomeMinor - $yearlyExpenseMinor;

        $typeCounts = DB::table('transactions')
            ->selectRaw('type, COUNT(*) as tx_count')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->groupBy('type')
            ->pluck('tx_count', 'type');

        $incomeCount = (int) ($typeCounts[TransactionType::Income->value] ?? 0);
        $expenseCount = (int) ($typeCounts[TransactionType::Expense->value] ?? 0);

        $recentTransactions = Transaction::query()
            ->forUser($user)
            ->betweenDates($monthStart, $monthEnd)
            ->with('category:id,user_id,name,type,color')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'type' => $transaction->type->value,
                'type_label' => $transaction->type->label(),
                'amount_minor' => $transaction->amount_minor,
                'amount_formatted' => Money::formatMinor($transaction->amount_minor),
                'date' => $transaction->date->toDateString(),
                'description' => $transaction->description,
                'category' => $transaction->category ? [
                    'id' => $transaction->category->id,
                    'name' => $transaction->category->name,
                    'color' => $transaction->category->color,
                ] : null,
            ])
            ->all();

        $previousMonth = $monthStart->copy()->subMonthNoOverflow()->format('Y-m');
        $nextMonth = $monthStart->copy()->addMonthNoOverflow()->format('Y-m');
        $currentMonth = now()->format('Y-m');

        return Inertia::render('Dashboard/Index', [
            'selectedMonth' => $month,
            'monthMeta' => [
                'month' => $month,
                'label' => $this->formatHungarianMonth($monthStart),
                'previous_month' => $previousMonth,
                'previous_label' => $this->formatHungarianMonth($monthStart->copy()->subMonthNoOverflow()),
                'next_month' => $nextMonth,
                'current_month' => $currentMonth,
                'date_from' => $monthStart->toDateString(),
                'date_to' => $monthEnd->toDateString(),
                'is_current_month' => $month === $currentMonth,
            ],
            'summary' => $summary,
            'comparison' => [
                'previous_income_minor' => $previousIncomeMinor,
                'previous_expense_minor' => $previousExpenseMinor,
                'income_delta_minor' => $incomeDeltaMinor,
                'income_delta_formatted' => $this->formatSignedDelta($incomeDeltaMinor),
                'expense_delta_minor' => $expenseDeltaMinor,
                'expense_delta_formatted' => $this->formatSignedDelta($expenseDeltaMinor),
                'balance_delta_minor' => $balanceDeltaMinor,
                'balance_delta_formatted' => $this->formatSignedDelta($balanceDeltaMinor),
                'expense_to_income_percent' => $summary['income_minor'] > 0
                    ? round(($summary['expense_minor'] / $summary['income_minor']) * 100, 1)
                    : null,
                'savings_rate_percent' => $summary['income_minor'] > 0
                    ? round(($summary['balance_minor'] / $summary['income_minor']) * 100, 1)
                    : null,
            ],
            'categoryBreakdown' => $categoryBreakdown,
            'yearlyTrend' => $yearlyTrend->all(),
            'yearlyTotals' => [
                'income_minor' => $yearlyIncomeMinor,
                'expense_minor' => $yearlyExpenseMinor,
                'balance_minor' => $yearlyBalanceMinor,
                'income_formatted' => Money::formatMinor($yearlyIncomeMinor),
                'expense_formatted' => Money::formatMinor($yearlyExpenseMinor),
                'balance_formatted' => Money::formatMinor($yearlyBalanceMinor),
            ],
            'recentTransactions' => $recentTransactions,
            'monthStats' => [
                'transaction_count' => $incomeCount + $expenseCount,
                'income_count' => $incomeCount,
                'expense_count' => $expenseCount,
            ],
        ]);
    }

    private function resolveMonth(mixed $rawMonth): string
    {
        if (is_string($rawMonth) && preg_match('/^(19\d{2}|20\d{2}|2100)-(0[1-9]|1[0-2])$/', $rawMonth) === 1) {
            return $rawMonth;
        }

        return now()->format('Y-m');
    }

    private function formatHungarianMonth(Carbon $date): string
    {
        $monthName = self::HUNGARIAN_MONTHS[$date->month] ?? $date->format('m');

        return "{$date->year}. {$monthName}";
    }

    private function formatSignedDelta(int $deltaMinor): string
    {
        $formatted = Money::formatMinor($deltaMinor);

        return $deltaMinor > 0 ? "+{$formatted}" : $formatted;
    }
}
