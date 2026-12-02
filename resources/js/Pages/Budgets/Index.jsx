import BudgetModal from '@/Components/Budgets/BudgetModal';
import { BudgetStatusCard } from '@/Components/Budgets/BudgetStatusCard';
import MonthSelector from '@/Components/Dashboard/MonthSelector';
import Modal from '@/Components/Modal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useCallback, useState } from 'react';

export default function BudgetsIndex({
    selectedMonth,
    monthMeta,
    budgets,
    budgetSummary,
    expenseCategories,
}) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingBudget, setEditingBudget] = useState(null);
    const [deletingBudget, setDeletingBudget] = useState(null);

    const existingCategoryIds = budgets.map((budget) => budget.category_id);

    const handleMonthChange = useCallback(
        (nextMonth) => {
            if (!nextMonth || nextMonth === selectedMonth) {
                return;
            }

            router.get(
                '/budgets',
                { month: nextMonth },
                {
                    preserveState: true,
                    preserveScroll: true,
                },
            );
        },
        [selectedMonth],
    );

    const openCreateModal = () => {
        setEditingBudget(null);
        setModalOpen(true);
    };

    const openEditModal = (budget) => {
        setEditingBudget(budget);
        setModalOpen(true);
    };

    const confirmDelete = () => {
        if (!deletingBudget) {
            return;
        }

        router.delete(`/budgets/${deletingBudget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeletingBudget(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
                            Költségkeretek & Ismétlődő tételek
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            <span className="font-medium text-slate-800">
                                {monthMeta.label}
                            </span>{' '}
                            — havi kategória-limitek és figyelmeztetések kezelése
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <MonthSelector
                            monthMeta={monthMeta}
                            onChangeMonth={handleMonthChange}
                        />
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700"
                        >
                            + Új költségkeret
                        </button>
                    </div>
                </div>
            }
        >
            <Head title="Költségkeretek & Ismétlődő tételek" />

            <div className="space-y-6">
                <section className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <span className="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">
                            Összesített havi keret
                        </span>
                        <p className="mt-2.5 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                            {budgetSummary.total_limit_formatted}
                        </p>
                        <p className="mt-2 text-xs text-slate-500">
                            {budgetSummary.total_count} beállított kategória
                        </p>
                    </div>

                    <div className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <span className="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">
                            Keretekhez tartozó költés
                        </span>
                        <p className="mt-2.5 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                            {budgetSummary.total_spent_formatted}
                        </p>
                        <p className="mt-2 text-xs text-slate-500">
                            {monthMeta.label} összesített kiadás
                        </p>
                    </div>

                    <div className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <span className="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500">
                            Állapot áttekintés
                        </span>
                        <div className="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <span className="rounded-md border border-emerald-200/80 bg-emerald-50 px-2.5 py-1 text-emerald-700 tabular-nums">
                                {budgetSummary.ok_count} rendben
                            </span>
                            <span className="rounded-md border border-amber-200/90 bg-amber-50 px-2.5 py-1 text-amber-800 tabular-nums">
                                {budgetSummary.warning_count} figyelmeztetés
                            </span>
                            <span className="rounded-md border border-rose-200/90 bg-rose-50 px-2.5 py-1 text-rose-700 tabular-nums">
                                {budgetSummary.exceeded_count} túllépve
                            </span>
                        </div>
                    </div>
                </section>

                <section className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    <div className="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h2 className="text-base font-semibold tracking-tight text-slate-900">
                                Havi kategória-költségkeretek
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Zöld: 80% alatt · Sárga: 80%–100% között · Piros:
                                100% feletti túllépés
                            </p>
                        </div>
                    </div>

                    {budgets.length === 0 ? (
                        <div className="py-12 text-center">
                            <p className="text-sm font-semibold text-slate-800">
                                Még nincs költségkeret a(z) {monthMeta.label}{' '}
                                hónapra
                            </p>
                            <p className="mt-1 text-xs text-slate-500">
                                Adj hozzá havi limitet a kiadási kategóriákhoz a
                                költések kontrollálásához.
                            </p>
                            <button
                                type="button"
                                onClick={openCreateModal}
                                className="mt-4 cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700"
                            >
                                + Első költségkeret létrehozása
                            </button>
                        </div>
                    ) : (
                        <div className="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            {budgets.map((budget) => (
                                <BudgetStatusCard
                                    key={budget.id}
                                    budget={budget}
                                    monthMeta={monthMeta}
                                    actions={
                                        <div className="flex items-center gap-3">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openEditModal(budget)
                                                }
                                                className="cursor-pointer font-semibold text-slate-600 hover:text-slate-900"
                                            >
                                                Szerkesztés
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setDeletingBudget(budget)
                                                }
                                                className="cursor-pointer font-semibold text-rose-600 hover:text-rose-800"
                                            >
                                                Törlés
                                            </button>
                                        </div>
                                    }
                                />
                            ))}
                        </div>
                    )}
                </section>

                <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    <div className="flex items-center justify-between gap-2">
                        <div>
                            <h2 className="text-base font-semibold tracking-tight text-slate-900">
                                Ismétlődő tételek
                            </h2>
                            <p className="mt-1 text-xs text-slate-500">
                                A havi fix bevételek és kiadások (pl. albérlet,
                                előfizetések) kezelőfelülete a következő
                                lépésben (EPIC-7) kerül ide.
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            <BudgetModal
                isOpen={modalOpen}
                onClose={() => setModalOpen(false)}
                expenseCategories={expenseCategories}
                selectedMonth={selectedMonth}
                existingCategoryIds={existingCategoryIds}
                budget={editingBudget}
            />

            <Modal
                isOpen={deletingBudget !== null}
                onClose={() => setDeletingBudget(null)}
                title="Költségkeret törlése"
                maxWidth="max-w-md"
            >
                {deletingBudget && (
                    <div className="space-y-4">
                        <p className="text-sm text-slate-600">
                            Biztosan törölni szeretnéd ezt a havi költségkeretet?
                        </p>
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm">
                            <div className="font-semibold text-slate-900">
                                {deletingBudget.category_name} —{' '}
                                {deletingBudget.limit_formatted}
                            </div>
                            <div className="mt-1 text-xs text-slate-500">
                                Hónap: {deletingBudget.month} · Aktuális költés:{' '}
                                {deletingBudget.spent_formatted}
                            </div>
                        </div>
                        <div className="flex justify-end gap-3 pt-2">
                            <button
                                type="button"
                                onClick={() => setDeletingBudget(null)}
                                className="cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Mégse
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                className="cursor-pointer rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
                            >
                                Törlés
                            </button>
                        </div>
                    </div>
                )}
            </Modal>
        </AuthenticatedLayout>
    );
}
