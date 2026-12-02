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
        ? 'border-emerald-200/90 bg-emerald-50/45 shadow-[0_1px_3px_rgba(5,150,105,0.06)]'
        : balanceNegative
          ? 'border-rose-200/90 bg-rose-50/45 shadow-[0_1px_3px_rgba(225,29,72,0.06)]'
          : 'border-slate-300/80 bg-slate-100/60 shadow-[0_1px_2px_rgba(15,23,42,0.04)]';

    const balanceDividerClass = balancePositive
        ? 'border-emerald-200/70'
        : balanceNegative
          ? 'border-rose-200/70'
          : 'border-slate-200/80';

    return (
        <section
            aria-label="Havi pénzügyi összefoglaló"
            className="grid grid-cols-1 gap-4 md:grid-cols-3"
        >
            <article className="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <div>
                    <div className="flex items-center justify-between gap-2">
                        <span className="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">
                            <span className="h-2 w-2 rounded-full bg-emerald-600" />
                            Havi bevétel
                        </span>
                        <span className="text-xs font-medium text-slate-400 tabular-nums">
                            {monthStats.income_count} tétel
                        </span>
                    </div>

                    <p className="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[1.65rem]">
                        {summary.income_formatted}
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                    <span className="text-slate-500">Előző hónaphoz</span>
                    {hasPreviousIncome ? (
                        <span
                            className={`font-semibold tabular-nums ${
                                comparison.income_delta_minor > 0
                                    ? 'text-emerald-700'
                                    : comparison.income_delta_minor < 0
                                      ? 'text-rose-700'
                                      : 'text-slate-600'
                            }`}
                        >
                            {comparison.income_delta_formatted}
                        </span>
                    ) : (
                        <span className="text-slate-400">Nincs havi bázis</span>
                    )}
                </div>
            </article>

            <article className="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <div>
                    <div className="flex items-center justify-between gap-2">
                        <span className="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">
                            <span className="h-2 w-2 rounded-full bg-rose-600" />
                            Havi kiadás
                        </span>
                        <span className="text-xs font-medium text-slate-400 tabular-nums">
                            {monthStats.expense_count} tétel
                        </span>
                    </div>

                    <p className="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[1.65rem]">
                        {summary.expense_formatted}
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                    <span className="text-slate-500">Előző hónaphoz</span>
                    {hasPreviousExpense ? (
                        <span
                            className={`font-semibold tabular-nums ${
                                comparison.expense_delta_minor > 0
                                    ? 'text-rose-700'
                                    : comparison.expense_delta_minor < 0
                                      ? 'text-emerald-700'
                                      : 'text-slate-600'
                            }`}
                        >
                            {comparison.expense_delta_formatted}
                        </span>
                    ) : (
                        <span className="text-slate-400">Nincs havi bázis</span>
                    )}
                </div>
            </article>

            <article
                className={`flex flex-col justify-between rounded-2xl border p-5 ${balanceSurfaceClasses}`}
            >
                <div>
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-600">
                            Nettó egyenleg
                        </span>
                        <span
                            className={`rounded-md px-2 py-0.5 text-[11px] font-semibold ${
                                balancePositive
                                    ? 'bg-emerald-100/90 text-emerald-800'
                                    : balanceNegative
                                      ? 'bg-rose-100/90 text-rose-800'
                                      : 'bg-slate-200/80 text-slate-700'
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
                                ? 'text-emerald-950'
                                : balanceNegative
                                  ? 'text-rose-950'
                                  : 'text-slate-900'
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
                                <span className="text-slate-600">
                                    Megtakarítási ráta
                                </span>
                                <span
                                    className={`font-semibold tabular-nums ${
                                        savingsRate >= 0
                                            ? 'text-emerald-700'
                                            : 'text-rose-700'
                                    }`}
                                >
                                    {formatPercentHu(savingsRate)}
                                </span>
                            </div>
                            <div
                                className={`mt-2 h-1.5 w-full overflow-hidden rounded-full ${
                                    savingsRate >= 0
                                        ? 'bg-emerald-100'
                                        : 'bg-rose-100'
                                }`}
                            >
                                <div
                                    className={`h-full rounded-full transition-all duration-300 ${
                                        savingsRate >= 0
                                            ? 'bg-emerald-600'
                                            : 'bg-rose-600'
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
                        <div className="flex items-center justify-between text-xs text-slate-500">
                            <span>Kiadás / Bevétel arány</span>
                            <span>Nincs havi bevétel</span>
                        </div>
                    )}
                </div>
            </article>
        </section>
    );
}
