import { useSystemDarkMode } from '@/hooks/useSystemDarkMode';
import { formatPercentHu } from '@/utils/formatters';
import { Link } from '@inertiajs/react';
import {
    ArcElement,
    Chart,
    DoughnutController,
    Tooltip,
} from 'chart.js';
import { useEffect, useRef, useState } from 'react';

Chart.register(DoughnutController, ArcElement, Tooltip);

export default function CategoryBreakdownChart({
    items,
    expenseFormatted,
    monthMeta,
}) {
    const canvasRef = useRef(null);
    const chartRef = useRef(null);
    const [hoveredIndex, setHoveredIndex] = useState(null);
    const isDark = useSystemDarkMode();

    useEffect(() => {
        setHoveredIndex(null);

        const canvas = canvasRef.current;
        if (!canvas || items.length === 0) {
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

        const chart = new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: items.map((item) => item.category_name),
                datasets: [
                    {
                        data: items.map((item) => item.total_minor / 100),
                        backgroundColor: items.map(
                            (item) => item.category_color || '#64748b',
                        ),
                        borderColor: isDark ? '#0f172a' : '#ffffff',
                        borderWidth: 2.5,
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                animation: {
                    duration: 240,
                },
                onHover: (_event, elements) => {
                    if (elements.length > 0) {
                        setHoveredIndex(elements[0].index);
                    } else {
                        setHoveredIndex(null);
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
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        usePointStyle: true,
                        callbacks: {
                            label: (context) => {
                                const item = items[context.dataIndex];
                                if (!item) {
                                    return '';
                                }
                                return ` ${item.total_formatted} (${formatPercentHu(item.share_percent)})`;
                            },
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
    }, [items, isDark]);

    const highlightSlice = (index) => {
        setHoveredIndex(index);
        const chart = chartRef.current;
        if (!chart) {
            return;
        }

        if (index === null) {
            chart.setActiveElements([]);
            chart.tooltip?.setActiveElements([], { x: 0, y: 0 });
        } else {
            chart.setActiveElements([{ datasetIndex: 0, index }]);
        }
        chart.update('none');
    };

    return (
        <section className="flex h-full flex-col rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                        Kiadások kategóriánként
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {monthMeta.label} ·{' '}
                        {items.length > 0
                            ? `${items.length} aktív kategória`
                            : 'Nincs kiadási tétel'}
                    </p>
                </div>

                {items.length > 0 && (
                    <Link
                        href={`/transactions?date_from=${monthMeta.date_from}&date_to=${monthMeta.date_to}&type=expense`}
                        className="shrink-0 text-xs font-semibold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
                    >
                        Szűrés →
                    </Link>
                )}
            </div>

            {items.length === 0 ? (
                <div className="flex flex-1 flex-col items-center justify-center py-10 text-center">
                    <svg
                        className="h-20 w-20 text-slate-200 dark:text-slate-700"
                        viewBox="0 0 80 80"
                        fill="none"
                    >
                        <circle
                            cx="40"
                            cy="40"
                            r="28"
                            stroke="currentColor"
                            strokeWidth="8"
                            strokeDasharray="6 6"
                        />
                    </svg>
                    <p className="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-200">
                        Nincs rögzített kiadás ebben a hónapban
                    </p>
                    <p className="mt-1 max-w-xs text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        A(z) {monthMeta.label} időszakban még nem történt kiadás.
                        Rögzíts egy tételt, vagy válassz másik hónapot.
                    </p>
                    <Link
                        href="/transactions"
                        className="mt-4 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Tranzakció felvitele
                    </Link>
                </div>
            ) : (
                <div className="mt-4 flex flex-1 flex-col justify-between gap-5">
                    <div className="relative mx-auto h-56 w-56 max-w-full">
                        <canvas
                            ref={canvasRef}
                            aria-label="Havi kiadások kategóriánként grafikon"
                        />
                        <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-7 text-center">
                            <span className="line-clamp-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-slate-400 dark:text-slate-400">
                                {hoveredIndex !== null && items[hoveredIndex]
                                    ? items[hoveredIndex].category_name
                                    : 'Összes kiadás'}
                            </span>
                            <span className="mt-1 text-sm font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[15px] dark:text-slate-100">
                                {hoveredIndex !== null && items[hoveredIndex]
                                    ? items[hoveredIndex].total_formatted
                                    : expenseFormatted}
                            </span>
                            {hoveredIndex !== null && items[hoveredIndex] && (
                                <span className="mt-0.5 text-[11px] font-semibold text-slate-500 tabular-nums dark:text-slate-400">
                                    {formatPercentHu(
                                        items[hoveredIndex].share_percent,
                                    )}
                                </span>
                            )}
                        </div>
                    </div>

                    <div className="max-h-64 space-y-2 overflow-y-auto border-t border-slate-100 pt-4 pr-1 dark:border-slate-800">
                        {items.map((item, index) => {
                            const isHighlighted = hoveredIndex === index;
                            return (
                                <Link
                                    key={item.category_id}
                                    href={`/transactions?date_from=${monthMeta.date_from}&date_to=${monthMeta.date_to}&type=expense&category_id=${item.category_id}`}
                                    onMouseEnter={() => highlightSlice(index)}
                                    onMouseLeave={() => highlightSlice(null)}
                                    className={`block rounded-xl px-2.5 py-2 transition ${
                                        isHighlighted
                                            ? 'bg-slate-50 dark:bg-slate-800/80'
                                            : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/50'
                                    }`}
                                >
                                    <div className="flex items-center justify-between gap-3 text-xs">
                                        <div className="flex min-w-0 items-center gap-2">
                                            <span
                                                className="h-2.5 w-2.5 shrink-0 rounded-full"
                                                style={{
                                                    backgroundColor:
                                                        item.category_color,
                                                }}
                                            />
                                            <span className="truncate font-medium text-slate-800 dark:text-slate-200">
                                                {item.category_name}
                                            </span>
                                        </div>

                                        <div className="flex shrink-0 items-center gap-2.5 tabular-nums">
                                            <span className="font-semibold text-slate-900 dark:text-slate-100">
                                                {item.total_formatted}
                                            </span>
                                            <span className="w-11 text-right text-slate-500 dark:text-slate-400">
                                                {formatPercentHu(
                                                    item.share_percent,
                                                )}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="mt-1.5 h-1 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div
                                            className="h-full rounded-full transition-all duration-300"
                                            style={{
                                                width: `${Math.min(100, item.share_percent)}%`,
                                                backgroundColor:
                                                    item.category_color,
                                            }}
                                        />
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                </div>
            )}
        </section>
    );
}
