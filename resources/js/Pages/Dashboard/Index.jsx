import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function DashboardIndex() {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">
                        Dashboard
                    </h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Havi egyenleg, kategória szerinti bontás és éves pénzügyi trendek.
                    </p>
                </div>
            }
        >
            <Head title="Dashboard" />

            <div className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 className="text-base font-semibold text-slate-900">
                    Kiadáskövető áttekintés előkészítve
                </h2>
                <p className="mt-2 text-sm text-slate-600">
                    A havi KPI kártyák, a Chart.js grafikonok és a költségkeret-figyelmeztetések a következő fejlesztési lépésekben kerülnek ide.
                </p>
                <div className="mt-4 flex flex-wrap gap-3">
                    <Link
                        href="/transactions"
                        className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                    >
                        Tranzakciók megnyitása
                    </Link>
                    <Link
                        href="/budgets"
                        className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Költségkeretek & Ismétlődő tételek
                    </Link>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
