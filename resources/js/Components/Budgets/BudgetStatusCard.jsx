import { formatPercentHu } from '@/utils/formatters';
import { Link } from '@inertiajs/react';

const STATUS_STYLES = {
    ok: {
        badgeLabel: 'Kereten belül',
        badgeClass:
            'border-emerald-200/80 bg-emerald-50 text-emerald-700 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300',
        barClass: 'bg-emerald-600 dark:bg-emerald-500',
        trackClass: 'bg-emerald-100/70 dark:bg-emerald-950/60',
        cardBorderClass:
            'border-slate-200/90 bg-white dark:border-slate-800 dark:bg-slate-900',
    },
    warning: {
        badgeLabel: '80% felett',
        badgeClass:
            'border-amber-200/90 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        barClass: 'bg-amber-500 dark:bg-amber-400',
        trackClass: 'bg-amber-100/80 dark:bg-amber-950/60',
        cardBorderClass:
            'border-amber-200/80 bg-white dark:border-amber-500/30 dark:bg-slate-900',
    },
    exceeded: {
        badgeLabel: 'Költségkeret túllépve!',
        badgeClass:
            'border-rose-200/90 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
        barClass: 'bg-rose-600 dark:bg-rose-500',
        trackClass: 'bg-rose-100/80 dark:bg-rose-950/60',
        cardBorderClass:
            'border-rose-200/90 bg-rose-50/20 dark:border-rose-500/30 dark:bg-rose-950/20',
    },
};

export function BudgetStatusCard({
    budget,
    monthMeta,
    actions = null,
}) {
    const style = STATUS_STYLES[budget.status] ?? STATUS_STYLES.ok;

    return (
        <article
            className={`flex flex-col justify-between rounded-2xl border p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none ${style.cardBorderClass}`}
        >
            <div>
                <div className="flex items-start justify-between gap-2">
                    <Link
                        href={`/transactions?date_from=${monthMeta.date_from}&date_to=${monthMeta.date_to}&type=expense&category_id=${budget.category_id}`}
                        className="group flex min-w-0 items-center gap-2"
                    >
                        <span
                            className="h-2.5 w-2.5 shrink-0 rounded-full"
                            style={{ backgroundColor: budget.category_color }}
                        />
                        <span className="truncate text-sm font-semibold text-slate-900 group-hover:text-emerald-700 dark:text-slate-100 dark:group-hover:text-emerald-400">
                            {budget.category_name}
                        </span>
                    </Link>

                    <span
                        className={`shrink-0 rounded-md border px-2 py-0.5 text-[11px] font-semibold ${style.badgeClass}`}
                    >
                        {style.badgeLabel}
                    </span>
                </div>

                <div className="mt-3 flex items-baseline justify-between gap-2 text-xs tabular-nums">
                    <div>
                        <span className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {budget.spent_formatted}
                        </span>
                        <span className="text-slate-500 dark:text-slate-400">
                            {' '}
                            / {budget.limit_formatted}
                        </span>
                    </div>
                    <span
                        className={`font-semibold ${
                            budget.status === 'exceeded'
                                ? 'text-rose-700 dark:text-rose-400'
                                : budget.status === 'warning'
                                  ? 'text-amber-700 dark:text-amber-300'
                                  : 'text-slate-700 dark:text-slate-300'
                        }`}
                    >
                        {formatPercentHu(budget.usage_percent)}
                    </span>
                </div>

                <div
                    className={`mt-2 h-2 w-full overflow-hidden rounded-full ${style.trackClass}`}
                >
                    <div
                        className={`h-full rounded-full transition-all duration-300 ${style.barClass}`}
                        style={{ width: `${budget.progress_percent}%` }}
                    />
                </div>
            </div>

            <div className="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-xs dark:border-slate-800">
                {budget.overspent_formatted ? (
                    <span className="font-medium text-rose-700 tabular-nums dark:text-rose-400">
                        Túllépés: {budget.overspent_formatted}
                    </span>
                ) : (
                    <span className="text-slate-500 tabular-nums dark:text-slate-400">
                        Maradt:{' '}
                        <span className="font-medium text-slate-700 dark:text-slate-200">
                            {budget.remaining_formatted}
                        </span>
                    </span>
                )}

                {actions}
            </div>
        </article>
    );
}
