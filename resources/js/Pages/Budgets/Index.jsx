import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function BudgetsIndex() {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">
                        Költségkeretek & Ismétlődő tételek
                    </h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Havi kategória-limitek és automatikusan ismétlődő tételek kezelése.
                    </p>
                </div>
            }
        >
            <Head title="Költségkeretek & Ismétlődő tételek" />

            <div className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <p className="text-sm text-slate-600">
                    A havi költségkeretek és ismétlődő tételek kezelőfelülete a Fázis 2-ben készül el.
                </p>
            </div>
        </AuthenticatedLayout>
    );
}
