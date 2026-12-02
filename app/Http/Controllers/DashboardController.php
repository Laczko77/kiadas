<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Services\BudgetStatusService;
use App\Services\ExpenseAnalyticsService;
use App\Support\Money;
use App\Support\MonthPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        ExpenseAnalyticsService $analytics,
        BudgetStatusService $budgetStatusService,
    ): Response {
        $user = $request->user();
        $month = MonthPeriod::resolve($request->query('month'));
        [$monthStart, $monthEnd] = $analytics->resolveMonthRange($month);
        $monthMeta = MonthPeriod::metadata($month);

        $summaryWithCounts = $analytics->monthlySummaryWithCounts($user, $month);
        $summary = [
            'month' => $summaryWithCounts['month'],
            'income_minor' => $summaryWithCounts['income_minor'],
            'expense_minor' => $summaryWithCounts['expense_minor'],
            'balance_minor' => $summaryWithCounts['balance_minor'],
            'income_formatted' => $summaryWithCounts['income_formatted'],
            'expense_formatted' => $summaryWithCounts['expense_formatted'],
            'balance_formatted' => $summaryWithCounts['balance_formatted'],
        ];
        $categoryBreakdownCollection = $analytics->monthlyCategoryBreakdown($user, $month, TransactionType::Expense)->values();
        $categoryBreakdown = $categoryBreakdownCollection->all();
        $yearlyTrend = $analytics->yearlyTrend($user, $month)->values();
        $budgets = $budgetStatusService->forUserAndMonth($user, $month, $categoryBreakdownCollection);
        $budgetSummary = $budgetStatusService->summarize($budgets);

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

        $incomeCount = $summaryWithCounts['income_count'];
        $expenseCount = $summaryWithCounts['expense_count'];

        $recentTransactions = DB::table('transactions')
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->select([
                'transactions.id',
                'transactions.type',
                'transactions.amount_minor',
                'transactions.date',
                'transactions.description',
                'categories.id as category_id',
                'categories.name as category_name',
                'categories.color as category_color',
            ])
            ->where('transactions.user_id', $user->id)
            ->whereBetween('transactions.date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderByDesc('transactions.date')
            ->orderByDesc('transactions.id')
            ->limit(6)
            ->get()
            ->map(function (object $row): array {
                $type = TransactionType::from((string) $row->type);
                $amountMinor = (int) $row->amount_minor;

                return [
                    'id' => (int) $row->id,
                    'type' => $type->value,
                    'type_label' => $type->label(),
                    'amount_minor' => $amountMinor,
                    'amount_formatted' => Money::formatMinor($amountMinor),
                    'date' => (string) $row->date,
                    'description' => $row->description !== null ? (string) $row->description : null,
                    'category' => $row->category_id !== null ? [
                        'id' => (int) $row->category_id,
                        'name' => (string) $row->category_name,
                        'color' => (string) $row->category_color,
                    ] : null,
                ];
            })
            ->all();

        return Inertia::render('Dashboard/Index', [
            'selectedMonth' => $month,
            'monthMeta' => $monthMeta,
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
            'budgets' => $budgets->all(),
            'budgetSummary' => $budgetSummary,
            'recentTransactions' => $recentTransactions,
            'monthStats' => [
                'transaction_count' => $incomeCount + $expenseCount,
                'income_count' => $incomeCount,
                'expense_count' => $expenseCount,
            ],
        ]);
    }

    private function formatSignedDelta(int $deltaMinor): string
    {
        $formatted = Money::formatMinor($deltaMinor);

        return $deltaMinor > 0 ? "+{$formatted}" : $formatted;
    }
}
