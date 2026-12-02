import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';

export default function BudgetModal({
    isOpen,
    onClose,
    expenseCategories,
    selectedMonth,
    existingCategoryIds,
    budget = null,
}) {
    const isEditing = budget !== null;

    const { data, setData, post, put, processing, errors, clearErrors } =
        useForm({
            category_id: '',
            month: selectedMonth,
            limit: '',
        });

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        clearErrors();

        if (budget) {
            setData({
                category_id: String(budget.category_id),
                month: budget.month,
                limit: budget.limit_decimal,
            });
            return;
        }

        const firstAvailable =
            expenseCategories.find(
                (category) => !existingCategoryIds.includes(category.id),
            ) ?? expenseCategories[0];

        setData({
            category_id: firstAvailable ? String(firstAvailable.id) : '',
            month: selectedMonth,
            limit: '',
        });
    }, [isOpen, budget, selectedMonth]);

    const submit = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEditing) {
            put(`/budgets/${budget.id}`, options);
        } else {
            post('/budgets', options);
        }
    };

    return (
        <Modal
            isOpen={isOpen}
            onClose={onClose}
            title={
                isEditing
                    ? 'Költségkeret szerkesztése'
                    : 'Új havi költségkeret'
            }
            maxWidth="max-w-md"
        >
            <form onSubmit={submit} className="space-y-4">
                <div>
                    <label
                        htmlFor="budget-category"
                        className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Kiadási kategória
                    </label>
                    <select
                        id="budget-category"
                        value={data.category_id}
                        onChange={(event) =>
                            setData('category_id', event.target.value)
                        }
                        required
                        className="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="" disabled>
                            Válassz kategóriát...
                        </option>
                        {expenseCategories.map((category) => {
                            const hasExisting =
                                !isEditing &&
                                data.month === selectedMonth &&
                                existingCategoryIds.includes(category.id);

                            return (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                    {hasExisting ? ' (már van keret)' : ''}
                                </option>
                            );
                        })}
                    </select>
                    {errors.category_id && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            {errors.category_id}
                        </p>
                    )}
                </div>

                <div>
                    <label
                        htmlFor="budget-month"
                        className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Hónap
                    </label>
                    <input
                        id="budget-month"
                        type="month"
                        value={data.month}
                        onChange={(event) =>
                            setData('month', event.target.value)
                        }
                        required
                        className="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 tabular-nums shadow-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    {errors.month && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            {errors.month}
                        </p>
                    )}
                </div>

                <div>
                    <label
                        htmlFor="budget-limit"
                        className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Havi limit (Ft)
                    </label>
                    <input
                        id="budget-limit"
                        type="text"
                        inputMode="decimal"
                        placeholder="pl. 60000"
                        value={data.limit}
                        onChange={(event) =>
                            setData('limit', event.target.value)
                        }
                        required
                        className="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 tabular-nums shadow-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    {errors.limit && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            {errors.limit}
                        </p>
                    )}
                </div>

                <div className="flex items-center justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                    <button
                        type="button"
                        onClick={onClose}
                        className="cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Mégse
                    </button>
                    <button
                        type="submit"
                        disabled={processing}
                        className="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {processing
                            ? 'Mentés...'
                            : isEditing
                              ? 'Limit frissítése'
                              : 'Keret mentése'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
