import { BudgetStatusCard } from '@/Components/Budgets/BudgetStatusCard';
import { Link } from '@inertiajs/react';

export default function BudgetStatusWidget({
    budgets,
    budgetSummary,
    monthMeta,
}) {
    if (budgets.length === 0) {
        return (
            <section
                aria-label="Havi költségkeretek"
                className="flex flex-col justify-between gap-3 rounded-2xl border border-dashed border-slate-300/80 bg-white/80 px-5 py-4 sm:flex-row sm:items-center dark:border-slate-700 dark:bg-slate-900/60"
            >
                <div>
                    <h2 className="text-sm font-semibold text-slate-800 dark:text-slate-200">
                        Nincs beállított költségkeret a(z) {monthMeta.label}{' '}
                        hónapra
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Állíts be kategória-limiteket a túlköltés elkerüléséhez.
                    </p>
                </div>
                <Link
                    href={`/budgets?month=${monthMeta.month}`}
                    prefetch
                    className="inline-flex shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-slate-600 dark:hover:bg-slate-700"
                >
                    Költségkeret beállítása →
                </Link>
            </section>
        );
    }

    return (
        <section
            aria-label="Havi költségkeretek"
            className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-none"
        >
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-wrap items-center gap-2.5">
                    <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                        Havi költségkeretek
                    </h2>

                    {budgetSummary.exceeded_count > 0 && (
                        <span className="rounded-md border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                            {budgetSummary.exceeded_count} túllépve
                        </span>
                    )}

                    {budgetSummary.warning_count > 0 && (
                        <span className="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                            {budgetSummary.warning_count} figyelmeztetés
                        </span>
                    )}
                </div>

                <Link
                    href={`/budgets?month=${monthMeta.month}`}
                    prefetch
                    className="text-xs font-semibold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
                >
                    Költségkeretek kezelése →
                </Link>
            </div>

            <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                {budgets.map((budget) => (
                    <BudgetStatusCard
                        key={budget.id}
                        budget={budget}
                        monthMeta={monthMeta}
                        actions={
                            <Link
                                href={`/transactions?date_from=${monthMeta.date_from}&date_to=${monthMeta.date_to}&type=expense&category_id=${budget.category_id}`}
                                className="font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                            >
                                Tételek →
                            </Link>
                        }
                    />
                ))}
            </div>
        </section>
    );
}
