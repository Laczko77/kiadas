export default function MonthSelector({ monthMeta, onChangeMonth }) {
    const handleInputChange = (event) => {
        const nextValue = event.target.value;
        if (/^\d{4}-(0[1-9]|1[0-2])$/.test(nextValue)) {
            onChangeMonth(nextValue);
        }
    };

    return (
        <div className="flex flex-wrap items-center gap-2.5">
            <div className="inline-flex items-center overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)] focus-within:border-emerald-600 focus-within:ring-2 focus-within:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-800 dark:shadow-none">
                <button
                    type="button"
                    onClick={() => onChangeMonth(monthMeta.previous_month)}
                    aria-label="Előző hónap"
                    title={`Előző hónap (${monthMeta.previous_month})`}
                    className="flex h-9 w-9 cursor-pointer items-center justify-center border-r border-slate-200 text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                >
                    <svg
                        className="h-4 w-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        strokeWidth="2"
                        stroke="currentColor"
                    >
                        <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            d="M15.75 19.5L8.25 12l7.5-7.5"
                        />
                    </svg>
                </button>

                <label className="relative flex items-center">
                    <span className="sr-only">Kiválasztott hónap</span>
                    <input
                        type="month"
                        value={monthMeta.month}
                        onChange={handleInputChange}
                        aria-label="Hónap kiválasztása"
                        className="h-9 cursor-pointer border-0 bg-transparent px-3 text-sm font-semibold text-slate-800 tabular-nums focus:ring-0 focus:outline-none dark:text-slate-100"
                    />
                </label>

                <button
                    type="button"
                    onClick={() => onChangeMonth(monthMeta.next_month)}
                    aria-label="Következő hónap"
                    title={`Következő hónap (${monthMeta.next_month})`}
                    className="flex h-9 w-9 cursor-pointer items-center justify-center border-l border-slate-200 text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                >
                    <svg
                        className="h-4 w-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        strokeWidth="2"
                        stroke="currentColor"
                    >
                        <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            d="M8.25 4.5l7.5 7.5-7.5 7.5"
                        />
                    </svg>
                </button>
            </div>

            {!monthMeta.is_current_month && (
                <button
                    type="button"
                    onClick={() => onChangeMonth(monthMeta.current_month)}
                    className="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-slate-600 dark:hover:bg-slate-700"
                >
                    Aktuális hónap
                </button>
            )}
        </div>
    );
}
