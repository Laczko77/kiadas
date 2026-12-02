import BudgetStatusWidget from '@/Components/Dashboard/BudgetStatusWidget';
import CategoryBreakdownChart from '@/Components/Dashboard/CategoryBreakdownChart';
import KpiSummaryGrid from '@/Components/Dashboard/KpiSummaryGrid';
import MonthSelector from '@/Components/Dashboard/MonthSelector';
import RecentMonthTransactions from '@/Components/Dashboard/RecentMonthTransactions';
import YearlyTrendChart from '@/Components/Dashboard/YearlyTrendChart';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useCallback } from 'react';

export default function DashboardIndex({
    selectedMonth,
    monthMeta,
    summary,
    comparison,
    categoryBreakdown,
    yearlyTrend,
    yearlyTotals,
    budgets,
    budgetSummary,
    recentTransactions,
    monthStats,
}) {
    const handleMonthChange = useCallback(
        (nextMonth) => {
            if (!nextMonth || nextMonth === selectedMonth) {
                return;
            }

            router.get(
                '/dashboard',
                { month: nextMonth },
                {
                    preserveState: true,
                    preserveScroll: true,
                },
            );
        },
        [selectedMonth],
    );

    const topCategory =
        categoryBreakdown.length > 0 ? categoryBreakdown[0] : null;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                            Pénzügyi áttekintő
                        </h1>
                        <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                            <span className="font-medium text-slate-800 dark:text-slate-200">
                                {monthMeta.label}
                            </span>{' '}
                            — havi mérleg, kiadási szerkezet és 12 hónapos trend
                        </p>
                    </div>

                    <MonthSelector
                        monthMeta={monthMeta}
                        onChangeMonth={handleMonthChange}
                    />
                </div>
            }
        >
            <Head title="Dashboard" />

            <div className="space-y-6">
                <KpiSummaryGrid
                    summary={summary}
                    comparison={comparison}
                    monthStats={monthStats}
                />

                <BudgetStatusWidget
                    budgets={budgets}
                    budgetSummary={budgetSummary}
                    monthMeta={monthMeta}
                />

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="min-w-0 lg:col-span-7">
                        <YearlyTrendChart
                            series={yearlyTrend}
                            yearlyTotals={yearlyTotals}
                            selectedMonth={selectedMonth}
                            onSelectMonth={handleMonthChange}
                        />
                    </div>

                    <div className="min-w-0 lg:col-span-5">
                        <CategoryBreakdownChart
                            items={categoryBreakdown}
                            expenseFormatted={summary.expense_formatted}
                            monthMeta={monthMeta}
                        />
                    </div>
                </div>

                <RecentMonthTransactions
                    transactions={recentTransactions}
                    monthMeta={monthMeta}
                    monthStats={monthStats}
                    topCategory={topCategory}
                    expenseToIncomePercent={comparison.expense_to_income_percent}
                />
            </div>
        </AuthenticatedLayout>
    );
}
