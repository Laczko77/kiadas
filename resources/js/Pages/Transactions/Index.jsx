import CategoryManagerModal from '@/Components/CategoryManagerModal';
import CsvImportModal from '@/Components/CsvImportModal';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import TransactionModal from '@/Components/TransactionModal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

export default function TransactionsIndex({
    transactions,
    categories,
    filters,
}) {
    const [filterForm, setFilterForm] = useState({
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
        type: filters.type ?? '',
        category_id: filters.category_id ? String(filters.category_id) : '',
    });

    const [txModalOpen, setTxModalOpen] = useState(false);
    const [editingTransaction, setEditingTransaction] = useState(null);
    const [categoryModalOpen, setCategoryModalOpen] = useState(false);
    const [csvImportOpen, setCsvImportOpen] = useState(false);
    const [deletingTransaction, setDeletingTransaction] = useState(null);

    const exportParams = new URLSearchParams(
        Object.entries(filters)
            .filter(([, value]) => value !== null && value !== '')
            .map(([key, value]) => [key, String(value)]),
    ).toString();

    const exportUrl = exportParams
        ? `/transactions/export?${exportParams}`
        : '/transactions/export';

    const hasActiveFilters =
        filterForm.date_from !== '' ||
        filterForm.date_to !== '' ||
        filterForm.type !== '' ||
        filterForm.category_id !== '';

    const applyFilters = (event) => {
        event.preventDefault();

        const query = Object.fromEntries(
            Object.entries(filterForm).filter(([, value]) => value !== ''),
        );

        router.get('/transactions', query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        const cleared = {
            date_from: '',
            date_to: '',
            type: '',
            category_id: '',
        };
        setFilterForm(cleared);
        router.get('/transactions', {}, { preserveState: true });
    };

    const openCreateModal = () => {
        setEditingTransaction(null);
        setTxModalOpen(true);
    };

    const openEditModal = (transaction) => {
        setEditingTransaction(transaction);
        setTxModalOpen(true);
    };

    const confirmDelete = () => {
        if (!deletingTransaction) {
            return;
        }

        router.delete(`/transactions/${deletingTransaction.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeletingTransaction(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                            Tranzakciók
                        </h1>
                        <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                            Bevételek és kiadások rögzítése, szűrése és kategóriák kezelése.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            onClick={() => setCsvImportOpen(true)}
                            className="cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        >
                            CSV Import
                        </button>
                        <a
                            href={exportUrl}
                            className="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        >
                            CSV Export
                        </a>
                        <button
                            type="button"
                            onClick={() => setCategoryModalOpen(true)}
                            className="cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        >
                            Saját kategóriák
                        </button>
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700"
                        >
                            + Új tranzakció
                        </button>
                    </div>
                </div>
            }
        >
            <Head title="Tranzakciók" />

            <div className="space-y-6">
                <form
                    onSubmit={applyFilters}
                    className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-none"
                >
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        <div>
                            <label
                                htmlFor="filter-date-from"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Kezdő dátum
                            </label>
                            <input
                                id="filter-date-from"
                                type="date"
                                value={filterForm.date_from}
                                onChange={(e) =>
                                    setFilterForm((prev) => ({
                                        ...prev,
                                        date_from: e.target.value,
                                    }))
                                }
                                className="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="filter-date-to"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Záró dátum
                            </label>
                            <input
                                id="filter-date-to"
                                type="date"
                                value={filterForm.date_to}
                                onChange={(e) =>
                                    setFilterForm((prev) => ({
                                        ...prev,
                                        date_to: e.target.value,
                                    }))
                                }
                                className="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="filter-type"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Típus
                            </label>
                            <select
                                id="filter-type"
                                value={filterForm.type}
                                onChange={(e) =>
                                    setFilterForm((prev) => ({
                                        ...prev,
                                        type: e.target.value,
                                    }))
                                }
                                className="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option value="">Összes típus</option>
                                <option value="expense">Kiadás</option>
                                <option value="income">Bevétel</option>
                            </select>
                        </div>

                        <div>
                            <label
                                htmlFor="filter-category"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Kategória
                            </label>
                            <select
                                id="filter-category"
                                value={filterForm.category_id}
                                onChange={(e) =>
                                    setFilterForm((prev) => ({
                                        ...prev,
                                        category_id: e.target.value,
                                    }))
                                }
                                className="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option value="">Összes kategória</option>
                                {categories.map((category) => (
                                    <option key={category.id} value={category.id}>
                                        {category.name} (
                                        {category.type === 'income'
                                            ? 'Bevétel'
                                            : 'Kiadás'}
                                        )
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="flex items-end gap-2">
                            <button
                                type="submit"
                                className="flex-1 cursor-pointer rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-700"
                            >
                                Szűrés
                            </button>
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                >
                                    Törlés
                                </button>
                            )}
                        </div>
                    </div>
                </form>

                <div className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                    <div className="flex items-center justify-between border-b border-slate-200 px-6 py-3.5 dark:border-slate-800">
                        <span className="text-sm font-semibold text-slate-800 dark:text-slate-100">
                            Tételek listája
                        </span>
                        <span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            Összesen {transactions.total} tétel
                        </span>
                    </div>

                    {transactions.data.length === 0 ? (
                        <div className="px-6 py-12 text-center">
                            <p className="text-sm font-medium text-slate-700 dark:text-slate-300">
                                Nincs a feltételeknek megfelelő tranzakció.
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Próbáld meg módosítani a szűrőket, vagy vegyél fel egy új tételt.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                                <thead className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                                    <tr>
                                        <th className="px-6 py-3">Dátum</th>
                                        <th className="px-6 py-3">Kategória</th>
                                        <th className="px-6 py-3">Típus</th>
                                        <th className="px-6 py-3">Megjegyzés</th>
                                        <th className="px-6 py-3 text-right">
                                            Összeg
                                        </th>
                                        <th className="px-6 py-3 text-right">
                                            Műveletek
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                                    {transactions.data.map((transaction) => (
                                        <tr
                                            key={transaction.id}
                                            className="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/50"
                                        >
                                            <td className="whitespace-nowrap px-6 py-3.5 font-medium text-slate-700 tabular-nums dark:text-slate-300">
                                                {transaction.date}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-3.5">
                                                {transaction.category ? (
                                                    <span className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                        <span
                                                            className="h-2.5 w-2.5 rounded-full"
                                                            style={{
                                                                backgroundColor:
                                                                    transaction
                                                                        .category
                                                                        .color,
                                                            }}
                                                        />
                                                        {
                                                            transaction.category
                                                                .name
                                                        }
                                                    </span>
                                                ) : (
                                                    <span className="text-slate-400 dark:text-slate-500">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-3.5">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                        transaction.type ===
                                                        'income'
                                                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                            : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                                                    }`}
                                                >
                                                    {transaction.type_label}
                                                </span>
                                            </td>
                                            <td className="max-w-xs truncate px-6 py-3.5 text-slate-600 dark:text-slate-300">
                                                {transaction.description ?? (
                                                    <span className="text-slate-400 dark:text-slate-500">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td
                                                className={`whitespace-nowrap px-6 py-3.5 text-right font-semibold tabular-nums ${
                                                    transaction.type ===
                                                    'income'
                                                        ? 'text-emerald-700 dark:text-emerald-400'
                                                        : 'text-rose-700 dark:text-rose-400'
                                                }`}
                                            >
                                                {transaction.type === 'income'
                                                    ? '+'
                                                    : '-'}{' '}
                                                {transaction.amount_formatted}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-3.5 text-right">
                                                <div className="inline-flex items-center gap-3">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            openEditModal(
                                                                transaction,
                                                            )
                                                        }
                                                        className="cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                                                    >
                                                        Szerkesztés
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setDeletingTransaction(
                                                                transaction,
                                                            )
                                                        }
                                                        className="cursor-pointer text-xs font-semibold text-rose-600 hover:text-rose-800 dark:text-rose-400 dark:hover:text-rose-300"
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

                    <Pagination paginator={transactions} />
                </div>
            </div>

            <TransactionModal
                isOpen={txModalOpen}
                onClose={() => setTxModalOpen(false)}
                categories={categories}
                transaction={editingTransaction}
            />

            <CategoryManagerModal
                isOpen={categoryModalOpen}
                onClose={() => setCategoryModalOpen(false)}
                categories={categories}
            />

            <CsvImportModal
                isOpen={csvImportOpen}
                onClose={() => setCsvImportOpen(false)}
            />

            <Modal
                isOpen={deletingTransaction !== null}
                onClose={() => setDeletingTransaction(null)}
                title="Tranzakció törlése"
                maxWidth="max-w-md"
            >
                {deletingTransaction && (
                    <div className="space-y-4">
                        <p className="text-sm text-slate-600 dark:text-slate-300">
                            Biztosan törölni szeretnéd ezt a tételt?
                        </p>
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm dark:border-slate-700 dark:bg-slate-800/70">
                            <div className="font-semibold text-slate-900 dark:text-slate-100">
                                {deletingTransaction.category?.name} —{' '}
                                {deletingTransaction.amount_formatted}
                            </div>
                            <div className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {deletingTransaction.date}
                                {deletingTransaction.description
                                    ? ` · ${deletingTransaction.description}`
                                    : ''}
                            </div>
                        </div>
                        <div className="flex justify-end gap-3 pt-2">
                            <button
                                type="button"
                                onClick={() => setDeletingTransaction(null)}
                                className="cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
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
