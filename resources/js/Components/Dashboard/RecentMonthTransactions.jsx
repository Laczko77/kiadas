import { formatPercentHu } from '@/utils/formatters';
import { Link } from '@inertiajs/react';

export default function RecentMonthTransactions({
    transactions,
    monthMeta,
    monthStats,
    topCategory,
    expenseToIncomePercent,
}) {
    return (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)] lg:col-span-8 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div>
                        <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                            Havi tételek
                        </h2>
                        <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Legutóbbi könyvelt mozgások a(z) {monthMeta.label}{' '}
                            időszakból
                        </p>
                    </div>

                    <Link
                        href={`/transactions?date_from=${monthMeta.date_from}&date_to=${monthMeta.date_to}`}
                        className="text-xs font-semibold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
                    >
                        {monthStats.transaction_count > 0
                            ? `Összes (${monthStats.transaction_count}) →`
                            : 'Tranzakciók →'}
                    </Link>
                </div>

                {transactions.length === 0 ? (
                    <div className="px-6 py-10 text-center">
                        <p className="text-sm font-medium text-slate-700 dark:text-slate-300">
                            Nincs tranzakció a(z) {monthMeta.label} hónapban.
                        </p>
                        <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            A tranzakciók oldalon rögzíthetsz új bevételt vagy
                            kiadást.
                        </p>
                    </div>
                ) : (
                    <div className="divide-y divide-slate-100 dark:divide-slate-800">
                        {transactions.map((transaction) => (
                            <div
                                key={transaction.id}
                                className="flex items-center justify-between gap-4 px-5 py-3.5 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/50"
                            >
                                <div className="flex min-w-0 items-center gap-3.5">
                                    <span
                                        className="h-2.5 w-2.5 shrink-0 rounded-full"
                                        style={{
                                            backgroundColor:
                                                transaction.category?.color ||
                                                '#64748b',
                                        }}
                                    />
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2">
                                            <span className="truncate text-sm font-medium text-slate-900 dark:text-slate-100">
                                                {transaction.description ||
                                                    transaction.category
                                                        ?.name ||
                                                    'Tranzakció'}
                                            </span>
                                            {transaction.category &&
                                                transaction.description && (
                                                    <span className="hidden rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600 sm:inline dark:bg-slate-800 dark:text-slate-300">
                                                        {
                                                            transaction.category
                                                                .name
                                                        }
                                                    </span>
                                                )}
                                        </div>
                                        <div className="mt-0.5 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                            {transaction.date}
                                        </div>
                                    </div>
                                </div>

                                <div
                                    className={`shrink-0 text-sm font-semibold tabular-nums ${
                                        transaction.type === 'income'
                                            ? 'text-emerald-700 dark:text-emerald-400'
                                            : 'text-rose-700 dark:text-rose-400'
                                    }`}
                                >
                                    {transaction.type === 'income' ? '+' : '-'}{' '}
                                    {transaction.amount_formatted}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </section>

            <aside className="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] lg:col-span-4 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                <div>
                    <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                        Havi fókuszpontok
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {monthMeta.label} szerkezeti mutatói
                    </p>

                    <dl className="mt-5 space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <dt className="text-xs text-slate-500 dark:text-slate-400">
                                Könyvelt tételek
                            </dt>
                            <dd className="text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                {monthStats.transaction_count} db
                            </dd>
                        </div>

                        <div className="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <dt className="text-xs text-slate-500 dark:text-slate-400">
                                Bevétel felhasználás
                            </dt>
                            <dd className="text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                {expenseToIncomePercent !== null
                                    ? formatPercentHu(expenseToIncomePercent)
                                    : '—'}
                            </dd>
                        </div>

                        <div className="flex items-start justify-between gap-3">
                            <dt className="text-xs text-slate-500 dark:text-slate-400">
                                Legnagyobb kiadás
                            </dt>
                            <dd className="text-right">
                                {topCategory ? (
                                    <div>
                                        <span className="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                                            <span
                                                className="h-2 w-2 rounded-full"
                                                style={{
                                                    backgroundColor:
                                                        topCategory.category_color,
                                                }}
                                            />
                                            {topCategory.category_name}
                                        </span>
                                        <span className="mt-0.5 block text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                            {topCategory.total_formatted} (
                                            {formatPercentHu(
                                                topCategory.share_percent,
                                            )}
                                            )
                                        </span>
                                    </div>
                                ) : (
                                    <span className="text-sm font-medium text-slate-400 dark:text-slate-500">
                                        —
                                    </span>
                                )}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div className="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <Link
                        href="/transactions"
                        prefetch
                        className="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-700"
                    >
                        Tranzakciók kezelése
                    </Link>
                    <Link
                        href="/budgets"
                        prefetch
                        className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-slate-600 dark:hover:bg-slate-700"
                    >
                        Költségkeretek & Ismétlődő tételek
                    </Link>
                </div>
            </aside>
        </div>
    );
}
