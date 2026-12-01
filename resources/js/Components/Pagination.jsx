import { Link } from '@inertiajs/react';

function formatLabel(label) {
    if (label.includes('Previous')) {
        return 'Előző';
    }
    if (label.includes('Next')) {
        return 'Következő';
    }
    return label.replace(/&laquo;|&raquo;/g, '').trim();
}

export default function Pagination({ paginator }) {
    if (!paginator || paginator.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-6 py-4 sm:flex-row">
            <p className="text-sm text-slate-600">
                Megjelenítve:{' '}
                <span className="font-semibold text-slate-900">
                    {paginator.from ?? 0}–{paginator.to ?? 0}
                </span>{' '}
                / {paginator.total} tétel
            </p>

            <nav className="flex flex-wrap items-center gap-1" aria-label="Lapozás">
                {paginator.links.map((link, index) => {
                    const text = formatLabel(link.label);

                    if (!link.url) {
                        return (
                            <span
                                key={`${text}-${index}`}
                                className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-400"
                            >
                                {text}
                            </span>
                        );
                    }

                    return (
                        <Link
                            key={`${text}-${index}`}
                            href={link.url}
                            preserveScroll
                            preserveState
                            className={`rounded-lg border px-3 py-1.5 text-xs font-medium transition ${
                                link.active
                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            }`}
                        >
                            {text}
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}
