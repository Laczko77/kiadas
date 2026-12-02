import RecurringTransactionModal from '@/Components/Budgets/RecurringTransactionModal';
import Modal from '@/Components/Modal';
import { router } from '@inertiajs/react';
import { useState } from 'react';

export default function RecurringTransactionsSection({
    recurringTransactions,
    categories,
}) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingItem, setEditingItem] = useState(null);
    const [deletingItem, setDeletingItem] = useState(null);

    const openCreateModal = () => {
        setEditingItem(null);
        setModalOpen(true);
    };

    const openEditModal = (item) => {
        setEditingItem(item);
        setModalOpen(true);
    };

    const toggleActive = (item) => {
        router.patch(
            `/recurring-transactions/${item.id}/toggle`,
            {},
            { preserveScroll: true },
        );
    };

    const confirmDelete = () => {
        if (!deletingItem) {
            return;
        }

        router.delete(`/recurring-transactions/${deletingItem.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeletingItem(null),
        });
    };

    const activeCount = recurringTransactions.filter(
        (item) => item.is_active,
    ).length;

    return (
        <>
            <section className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div className="flex items-center gap-2.5">
                            <h2 className="text-base font-semibold tracking-tight text-slate-900">
                                Ismétlődő tételek
                            </h2>
                            <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 tabular-nums">
                                {activeCount} aktív /{' '}
                                {recurringTransactions.length} összesen
                            </span>
                        </div>
                        <p className="mt-0.5 text-xs text-slate-500">
                            Fix havi bevételek és kiadások automatikus
                            könyvelése a hónap megadott napján (1–28.).
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={openCreateModal}
                        className="cursor-pointer self-start rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 sm:self-auto"
                    >
                        + Új ismétlődő tétel
                    </button>
                </div>

                {recurringTransactions.length === 0 ? (
                    <div className="px-6 py-12 text-center">
                        <p className="text-sm font-semibold text-slate-800">
                            Még nincs rögzített ismétlődő tétel
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            Állíts be rendszeres tételeket (pl. albérlet,
                            előfizetés, fizetés), hogy automatikusan
                            könyvelődjenek.
                        </p>
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="mt-4 cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                        >
                            + Első ismétlődő tétel felvétele
                        </button>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Megnevezés</th>
                                    <th className="px-5 py-3">Kategória</th>
                                    <th className="px-5 py-3">Ütemezés</th>
                                    <th className="px-5 py-3">Állapot</th>
                                    <th className="px-5 py-3 text-right">
                                        Összeg
                                    </th>
                                    <th className="px-5 py-3 text-right">
                                        Műveletek
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {recurringTransactions.map((item) => (
                                    <tr
                                        key={item.id}
                                        className={`transition hover:bg-slate-50/80 ${
                                            !item.is_active ? 'opacity-65' : ''
                                        }`}
                                    >
                                        <td className="px-5 py-3.5">
                                            <div className="font-medium text-slate-900">
                                                {item.description}
                                            </div>
                                            <div className="mt-0.5 text-xs text-slate-500 tabular-nums">
                                                {item.last_run_at
                                                    ? `Utoljára futott: ${item.last_run_at}`
                                                    : 'Még nem lett könyvelve'}
                                            </div>
                                        </td>

                                        <td className="whitespace-nowrap px-5 py-3.5">
                                            {item.category ? (
                                                <span className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-800">
                                                    <span
                                                        className="h-2.5 w-2.5 rounded-full"
                                                        style={{
                                                            backgroundColor:
                                                                item.category
                                                                    .color,
                                                        }}
                                                    />
                                                    {item.category.name}
                                                </span>
                                            ) : (
                                                <span className="text-slate-400">
                                                    —
                                                </span>
                                            )}
                                        </td>

                                        <td className="whitespace-nowrap px-5 py-3.5 text-xs font-medium text-slate-700 tabular-nums">
                                            Minden hónap {item.day_of_month}.
                                            napján
                                        </td>

                                        <td className="whitespace-nowrap px-5 py-3.5">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    toggleActive(item)
                                                }
                                                className={`cursor-pointer rounded-full border px-2.5 py-0.5 text-xs font-semibold transition ${
                                                    item.is_active
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                                        : 'border-slate-200 bg-slate-100 text-slate-600 hover:bg-slate-200'
                                                }`}
                                            >
                                                {item.is_active
                                                    ? 'Aktív'
                                                    : 'Szüneteltetve'}
                                            </button>
                                        </td>

                                        <td
                                            className={`whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums ${
                                                item.type === 'income'
                                                    ? 'text-emerald-700'
                                                    : 'text-rose-700'
                                            }`}
                                        >
                                            {item.type === 'income' ? '+' : '-'}{' '}
                                            {item.amount_formatted}
                                        </td>

                                        <td className="whitespace-nowrap px-5 py-3.5 text-right">
                                            <div className="inline-flex items-center gap-3">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openEditModal(item)
                                                    }
                                                    className="cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-900"
                                                >
                                                    Szerkesztés
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setDeletingItem(item)
                                                    }
                                                    className="cursor-pointer text-xs font-semibold text-rose-600 hover:text-rose-800"
                                                >
                                                    Törlés
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            <RecurringTransactionModal
                isOpen={modalOpen}
                onClose={() => setModalOpen(false)}
                categories={categories}
                recurring={editingItem}
            />

            <Modal
                isOpen={deletingItem !== null}
                onClose={() => setDeletingItem(null)}
                title="Ismétlődő tétel törlése"
                maxWidth="max-w-md"
            >
                {deletingItem && (
                    <div className="space-y-4">
                        <p className="text-sm text-slate-600">
                            Biztosan törölni szeretnéd ezt az ismétlődő tételt?
                        </p>
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm">
                            <div className="font-semibold text-slate-900">
                                {deletingItem.description} —{' '}
                                {deletingItem.amount_formatted}
                            </div>
                            <div className="mt-1 text-xs text-slate-500">
                                Minden hónap {deletingItem.day_of_month}.
                                napján · {deletingItem.category?.name}
                            </div>
                        </div>
                        <div className="flex justify-end gap-3 pt-2">
                            <button
                                type="button"
                                onClick={() => setDeletingItem(null)}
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
        </>
    );
}
