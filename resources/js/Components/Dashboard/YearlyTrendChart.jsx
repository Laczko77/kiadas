import { useSystemDarkMode } from '@/hooks/useSystemDarkMode';
import {
    formatCompactCurrencyAxis,
    formatMonthFullHu,
    formatMonthShortHu,
} from '@/utils/formatters';
import { Link } from '@inertiajs/react';
import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { useEffect, useRef, useState } from 'react';

Chart.register(
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Filler,
);

export default function YearlyTrendChart({
    series,
    yearlyTotals,
    selectedMonth,
    onSelectMonth,
}) {
    const canvasRef = useRef(null);
    const chartRef = useRef(null);
    const [chartMode, setChartMode] = useState('bar');
    const isDark = useSystemDarkMode();

    const hasAnyData = series.some(
        (item) => item.income_minor > 0 || item.expense_minor > 0,
    );

    const windowStartLabel =
        series.length > 0 ? formatMonthFullHu(series[0].month) : '';
    const windowEndLabel =
        series.length > 0
            ? formatMonthFullHu(series[series.length - 1].month)
            : '';

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas || !hasAnyData) {
            if (chartRef.current) {
                chartRef.current.destroy();
                chartRef.current = null;
            }
            return;
        }

        const existing = Chart.getChart(canvas);
        if (existing) {
            existing.destroy();
        }

        const labels = series.map((item, idx) =>
            formatMonthShortHu(item.month, idx),
        );
        const incomeValues = series.map((item) => item.income_minor / 100);
        const expenseValues = series.map((item) => item.expense_minor / 100);

        const incomeActiveColor = isDark ? '#10b981' : '#059669';
        const incomeMutedColor = isDark
            ? 'rgba(16, 185, 129, 0.52)'
            : 'rgba(16, 185, 129, 0.72)';
        const expenseActiveColor = isDark ? '#f43f5e' : '#e11d48';
        const expenseMutedColor = isDark
            ? 'rgba(244, 63, 94, 0.52)'
            : 'rgba(244, 63, 94, 0.72)';
        const pointBorderColor = isDark ? '#0f172a' : '#ffffff';

        const datasets =
            chartMode === 'bar'
                ? [
                      {
                          label: 'Bevétel',
                          data: incomeValues,
                          backgroundColor: series.map((item) =>
                              item.month === selectedMonth
                                  ? incomeActiveColor
                                  : incomeMutedColor,
                          ),
                          hoverBackgroundColor: incomeActiveColor,
                          borderRadius: 5,
                          borderSkipped: false,
                          maxBarThickness: 20,
                      },
                      {
                          label: 'Kiadás',
                          data: expenseValues,
                          backgroundColor: series.map((item) =>
                              item.month === selectedMonth
                                  ? expenseActiveColor
                                  : expenseMutedColor,
                          ),
                          hoverBackgroundColor: expenseActiveColor,
                          borderRadius: 5,
                          borderSkipped: false,
                          maxBarThickness: 20,
                      },
                  ]
                : [
                      {
                          label: 'Bevétel',
                          data: incomeValues,
                          borderColor: incomeActiveColor,
                          backgroundColor: isDark
                              ? 'rgba(16, 185, 129, 0.14)'
                              : 'rgba(16, 185, 129, 0.08)',
                          fill: true,
                          tension: 0.28,
                          borderWidth: 2.25,
                          pointRadius: series.map((item) =>
                              item.month === selectedMonth ? 5 : 2.5,
                          ),
                          pointHoverRadius: 6,
                          pointBackgroundColor: incomeActiveColor,
                          pointBorderColor,
                          pointBorderWidth: 1.5,
                      },
                      {
                          label: 'Kiadás',
                          data: expenseValues,
                          borderColor: expenseActiveColor,
                          backgroundColor: isDark
                              ? 'rgba(244, 63, 94, 0.12)'
                              : 'rgba(244, 63, 94, 0.06)',
                          fill: true,
                          tension: 0.28,
                          borderWidth: 2.25,
                          pointRadius: series.map((item) =>
                              item.month === selectedMonth ? 5 : 2.5,
                          ),
                          pointHoverRadius: 6,
                          pointBackgroundColor: expenseActiveColor,
                          pointBorderColor,
                          pointBorderWidth: 1.5,
                      },
                  ];

        const chart = new Chart(canvas, {
            type: chartMode,
            data: {
                labels,
                datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 240,
                },
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                onHover: (event, _elements, chart) => {
                    const target = event?.native?.target;
                    if (!target) {
                        return;
                    }
                    const hits = chart.getElementsAtEventForMode(
                        event,
                        'index',
                        { intersect: false },
                        true,
                    );
                    target.style.cursor =
                        hits.length > 0 ? 'pointer' : 'default';
                },
                onClick: (event, _elements, chart) => {
                    const hits = chart.getElementsAtEventForMode(
                        event,
                        'index',
                        { intersect: false },
                        true,
                    );
                    if (hits.length === 0) {
                        return;
                    }
                    const clicked = series[hits[0].index];
                    if (clicked && clicked.month !== selectedMonth) {
                        onSelectMonth(clicked.month);
                    }
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: isDark ? '#020617' : '#0f172a',
                        borderColor: isDark
                            ? 'rgba(148, 163, 184, 0.25)'
                            : 'transparent',
                        borderWidth: isDark ? 1 : 0,
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        footerColor: '#cbd5e1',
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        usePointStyle: true,
                        callbacks: {
                            title: (contexts) => {
                                const first = contexts[0];
                                const item = first
                                    ? series[first.dataIndex]
                                    : null;
                                return item
                                    ? formatMonthFullHu(item.month)
                                    : '';
                            },
                            label: (context) => {
                                const item = series[context.dataIndex];
                                if (!item) {
                                    return '';
                                }
                                return context.datasetIndex === 0
                                    ? ` Bevétel: ${item.income_formatted}`
                                    : ` Kiadás: ${item.expense_formatted}`;
                            },
                            afterBody: (contexts) => {
                                const first = contexts[0];
                                const item = first
                                    ? series[first.dataIndex]
                                    : null;
                                if (!item) {
                                    return [];
                                }
                                const prefix =
                                    item.balance_minor > 0 ? '+' : '';
                                return [
                                    ` Egyenleg: ${prefix}${item.balance_formatted}`,
                                ];
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        border: {
                            display: false,
                        },
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            autoSkipPadding: 10,
                            color: (context) => {
                                const item = series[context.index];
                                if (item?.month === selectedMonth) {
                                    return isDark ? '#f8fafc' : '#0f172a';
                                }
                                return isDark ? '#94a3b8' : '#64748b';
                            },
                            font: (context) => {
                                const item = series[context.index];
                                return {
                                    size: 11,
                                    weight:
                                        item?.month === selectedMonth
                                            ? '600'
                                            : '400',
                                };
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        border: {
                            display: false,
                        },
                        grid: {
                            color: isDark
                                ? 'rgba(148, 163, 184, 0.12)'
                                : '#f1f5f9',
                        },
                        ticks: {
                            maxTicksLimit: 6,
                            color: isDark ? '#94a3b8' : '#64748b',
                            font: {
                                size: 11,
                            },
                            callback: (value) =>
                                formatCompactCurrencyAxis(value),
                        },
                    },
                },
            },
        });

        chartRef.current = chart;

        return () => {
            chart.destroy();
            if (chartRef.current === chart) {
                chartRef.current = null;
            }
        };
    }, [series, chartMode, selectedMonth, hasAnyData, onSelectMonth, isDark]);

    return (
        <section className="flex h-full flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
            <div>
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                            Éves bevétel és kiadás trend
                        </h2>
                        <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {windowStartLabel} – {windowEndLabel} (12 hónap)
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <div className="flex items-center gap-3 text-xs font-medium text-slate-600 dark:text-slate-300">
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-xs bg-emerald-600 dark:bg-emerald-500" />
                                Bevétel
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-xs bg-rose-600 dark:bg-rose-500" />
                                Kiadás
                            </span>
                        </div>

                        <div
                            role="group"
                            aria-label="Grafikon típusa"
                            className="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                        >
                            <button
                                type="button"
                                onClick={() => setChartMode('bar')}
                                className={`cursor-pointer rounded-md px-2.5 py-1 font-medium transition ${
                                    chartMode === 'bar'
                                        ? 'bg-white text-slate-900 shadow-2xs dark:bg-slate-700 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'
                                }`}
                            >
                                Oszlop
                            </button>
                            <button
                                type="button"
                                onClick={() => setChartMode('line')}
                                className={`cursor-pointer rounded-md px-2.5 py-1 font-medium transition ${
                                    chartMode === 'line'
                                        ? 'bg-white text-slate-900 shadow-2xs dark:bg-slate-700 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'
                                }`}
                            >
                                Vonal
                            </button>
                        </div>
                    </div>
                </div>

                {hasAnyData ? (
                    <div className="mt-5 h-72 w-full">
                        <canvas
                            ref={canvasRef}
                            aria-label="Éves bevétel és kiadás trend grafikon"
                        />
                    </div>
                ) : (
                    <div className="flex h-72 flex-col items-center justify-center text-center">
                        <p className="text-sm font-semibold text-slate-800 dark:text-slate-200">
                            Még nincs elegendő adat a 12 hónapos trendhez
                        </p>
                        <p className="mt-1 max-w-sm text-xs text-slate-500 dark:text-slate-400">
                            Az elmúlt 12 hónapban még nem rögzítettél bevételt
                            vagy kiadást.
                        </p>
                        <Link
                            href="/transactions"
                            className="mt-4 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        >
                            Első tétel rögzítése
                        </Link>
                    </div>
                )}
            </div>

            <div className="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3 dark:border-slate-800">
                <div>
                    <span className="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        12 havi összbevétel
                    </span>
                    <span className="mt-0.5 block text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                        {yearlyTotals.income_formatted}
                    </span>
                </div>
                <div>
                    <span className="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        12 havi összkiadás
                    </span>
                    <span className="mt-0.5 block text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                        {yearlyTotals.expense_formatted}
                    </span>
                </div>
                <div>
                    <span className="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        12 havi nettó mérleg
                    </span>
                    <span
                        className={`mt-0.5 block text-sm font-semibold tabular-nums ${
                            yearlyTotals.balance_minor > 0
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : yearlyTotals.balance_minor < 0
                                  ? 'text-rose-700 dark:text-rose-400'
                                  : 'text-slate-800 dark:text-slate-200'
                        }`}
                    >
                        {yearlyTotals.balance_minor > 0 ? '+' : ''}
                        {yearlyTotals.balance_formatted}
                    </span>
                </div>
            </div>
        </section>
    );
}
