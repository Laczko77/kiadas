import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function TransactionsIndex() {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">
                        Tranzakciók
                    </h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Bevételek és kiadások rögzítése, szűrése és CSV import/export.
                    </p>
                </div>
            }
        >
            <Head title="Tranzakciók" />

            <div className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <p className="text-sm text-slate-600">
                    A tranzakciók táblázata, szűrői és a CSV műveletek a következő feladatokban készülnek el.
                </p>
            </div>
        </AuthenticatedLayout>
    );
}
