import { formatPercentHu } from '@/utils/formatters';

export default function KpiSummaryGrid({ summary, comparison, monthStats }) {
    const balancePositive = summary.balance_minor > 0;
    const balanceNegative = summary.balance_minor < 0;

    const savingsRate = comparison.savings_rate_percent;
    const clampedRate =
        savingsRate === null ? 0 : Math.max(0, Math.min(100, savingsRate));

    const hasPreviousIncome =
        comparison.previous_income_minor > 0 || summary.income_minor > 0;
    const hasPreviousExpense =
        comparison.previous_expense_minor > 0 || summary.expense_minor > 0;

    const balanceSurfaceClasses = balancePositive
        ? 'border-emerald-200/90 bg-emerald-50/45 shadow-[0_1px_3px_rgba(5,150,105,0.06)] dark:border-emerald-500/30 dark:bg-emerald-950/35 dark:shadow-none'
        : balanceNegative
          ? 'border-rose-200/90 bg-rose-50/45 shadow-[0_1px_3px_rgba(225,29,72,0.06)] dark:border-rose-500/30 dark:bg-rose-950/35 dark:shadow-none'
          : 'border-slate-300/80 bg-slate-100/60 shadow-[0_1px_2px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-800/70 dark:shadow-none';

    const balanceDividerClass = balancePositive
        ? 'border-emerald-200/70 dark:border-emerald-500/20'
        : balanceNegative
          ? 'border-rose-200/70 dark:border-rose-500/20'
          : 'border-slate-200/80 dark:border-slate-700';

    return (
        <section
            aria-label="Havi pénzügyi összefoglaló"
            className="grid grid-cols-1 gap-4 md:grid-cols-3"
        >
            <article className="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                <div>
                    <div className="flex items-center justify-between gap-2">
                        <span className="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-slate-400">
                            <span className="h-2 w-2 rounded-full bg-emerald-600 dark:bg-emerald-400" />
                            Havi bevétel
                        </span>
                        <span className="text-xs font-medium text-slate-400 tabular-nums dark:text-slate-500">
                            {monthStats.income_count} tétel
                        </span>
                    </div>

                    <p className="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[1.65rem] dark:text-slate-100">
                        {summary.income_formatted}
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                    <span className="text-slate-500 dark:text-slate-400">
                        Előző hónaphoz
                    </span>
                    {hasPreviousIncome ? (
                        <span
                            className={`font-semibold tabular-nums ${
                                comparison.income_delta_minor > 0
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : comparison.income_delta_minor < 0
                                      ? 'text-rose-700 dark:text-rose-400'
                                      : 'text-slate-600 dark:text-slate-300'
                            }`}
                        >
                            {comparison.income_delta_formatted}
                        </span>
                    ) : (
                        <span className="text-slate-400 dark:text-slate-500">
                            Nincs havi bázis
                        </span>
                    )}
                </div>
            </article>

            <article className="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                <div>
                    <div className="flex items-center justify-between gap-2">
                        <span className="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-slate-400">
                            <span className="h-2 w-2 rounded-full bg-rose-600 dark:bg-rose-400" />
                            Havi kiadás
                        </span>
                        <span className="text-xs font-medium text-slate-400 tabular-nums dark:text-slate-500">
                            {monthStats.expense_count} tétel
                        </span>
                    </div>

                    <p className="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[1.65rem] dark:text-slate-100">
                        {summary.expense_formatted}
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                    <span className="text-slate-500 dark:text-slate-400">
                        Előző hónaphoz
                    </span>
                    {hasPreviousExpense ? (
                        <span
                            className={`font-semibold tabular-nums ${
                                comparison.expense_delta_minor > 0
                                    ? 'text-rose-700 dark:text-rose-400'
                                    : comparison.expense_delta_minor < 0
                                      ? 'text-emerald-700 dark:text-emerald-400'
                                      : 'text-slate-600 dark:text-slate-300'
                            }`}
                        >
                            {comparison.expense_delta_formatted}
                        </span>
                    ) : (
                        <span className="text-slate-400 dark:text-slate-500">
                            Nincs havi bázis
                        </span>
                    )}
                </div>
            </article>

            <article
                className={`flex flex-col justify-between rounded-2xl border p-5 ${balanceSurfaceClasses}`}
            >
                <div>
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-600 dark:text-slate-300">
                            Nettó egyenleg
                        </span>
                        <span
                            className={`rounded-md px-2 py-0.5 text-[11px] font-semibold ${
                                balancePositive
                                    ? 'bg-emerald-100/90 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                                    : balanceNegative
                                      ? 'bg-rose-100/90 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300'
                                      : 'bg-slate-200/80 text-slate-700 dark:bg-slate-700 dark:text-slate-200'
                            }`}
                        >
                            {balancePositive
                                ? 'Többlet'
                                : balanceNegative
                                  ? 'Hiány'
                                  : 'Nullszaldó'}
                        </span>
                    </div>

                    <p
                        className={`mt-3 text-2xl font-bold tracking-tight tabular-nums sm:text-[1.85rem] ${
                            balancePositive
                                ? 'text-emerald-950 dark:text-emerald-100'
                                : balanceNegative
                                  ? 'text-rose-950 dark:text-rose-100'
                                  : 'text-slate-900 dark:text-slate-100'
                        }`}
                    >
                        {balancePositive ? '+' : ''}
                        {summary.balance_formatted}
                    </p>
                </div>

                <div className={`mt-4 border-t pt-3 ${balanceDividerClass}`}>
                    {savingsRate !== null ? (
                        <div>
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-slate-600 dark:text-slate-300">
                                    Megtakarítási ráta
                                </span>
                                <span
                                    className={`font-semibold tabular-nums ${
                                        savingsRate >= 0
                                            ? 'text-emerald-700 dark:text-emerald-300'
                                            : 'text-rose-700 dark:text-rose-300'
                                    }`}
                                >
                                    {formatPercentHu(savingsRate)}
                                </span>
                            </div>
                            <div
                                className={`mt-2 h-1.5 w-full overflow-hidden rounded-full ${
                                    savingsRate >= 0
                                        ? 'bg-emerald-100 dark:bg-emerald-950/70'
                                        : 'bg-rose-100 dark:bg-rose-950/70'
                                }`}
                            >
                                <div
                                    className={`h-full rounded-full transition-all duration-300 ${
                                        savingsRate >= 0
                                            ? 'bg-emerald-600 dark:bg-emerald-400'
                                            : 'bg-rose-600 dark:bg-rose-400'
                                    }`}
                                    style={{
                                        width: `${
                                            savingsRate < 0
                                                ? Math.min(
                                                      100,
                                                      Math.abs(savingsRate),
                                                  )
                                                : clampedRate
                                        }%`,
                                    }}
                                />
                            </div>
                        </div>
                    ) : (
                        <div className="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                            <span>Kiadás / Bevétel arány</span>
                            <span>Nincs havi bevétel</span>
                        </div>
                    )}
                </div>
            </article>
        </section>
    );
}
