import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';
import { useEffect, useMemo } from 'react';

const todayString = () => {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

export default function TransactionModal({
    isOpen,
    onClose,
    categories,
    transaction = null,
}) {
    const isEditing = transaction !== null;

    const { data, setData, post, put, processing, errors, clearErrors } =
        useForm({
            type: 'expense',
            category_id: '',
            amount: '',
            date: todayString(),
            description: '',
        });

    const categoriesForType = useMemo(
        () => categories.filter((category) => category.type === data.type),
        [categories, data.type],
    );

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        clearErrors();

        if (transaction) {
            setData({
                type: transaction.type,
                category_id: String(transaction.category_id),
                amount: transaction.amount_decimal,
                date: transaction.date,
                description: transaction.description ?? '',
            });
            return;
        }

        const defaultType = 'expense';
        const firstMatching = categories.find((c) => c.type === defaultType);

        setData({
            type: defaultType,
            category_id: firstMatching ? String(firstMatching.id) : '',
            amount: '',
            date: todayString(),
            description: '',
        });
    }, [isOpen, transaction]);

    const handleTypeChange = (nextType) => {
        const matchingCategories = categories.filter(
            (category) => category.type === nextType,
        );
        const currentStillValid = matchingCategories.some(
            (category) => String(category.id) === String(data.category_id),
        );

        setData((prev) => ({
            ...prev,
            type: nextType,
            category_id: currentStillValid
                ? prev.category_id
                : matchingCategories[0]
                  ? String(matchingCategories[0].id)
                  : '',
        }));
    };

    const submit = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEditing) {
            put(`/transactions/${transaction.id}`, options);
        } else {
            post('/transactions', options);
        }
    };

    return (
        <Modal
            isOpen={isOpen}
            onClose={onClose}
            title={isEditing ? 'Tranzakció szerkesztése' : 'Új tranzakció felvitele'}
        >
            <form onSubmit={submit} className="space-y-4">
                <div>
                    <span className="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Típus
                    </span>
                    <div className="mt-1.5 grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            onClick={() => handleTypeChange('expense')}
                            className={`cursor-pointer rounded-xl border px-3 py-2 text-sm font-semibold transition ${
                                data.type === 'expense'
                                    ? 'border-rose-600 bg-rose-50 text-rose-700 dark:border-rose-500 dark:bg-rose-500/15 dark:text-rose-300'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                            }`}
                        >
                            Kiadás
                        </button>
                        <button
                            type="button"
                            onClick={() => handleTypeChange('income')}
                            className={`cursor-pointer rounded-xl border px-3 py-2 text-sm font-semibold transition ${
                                data.type === 'income'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:border-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                            }`}
                        >
                            Bevétel
                        </button>
                    </div>
                    {errors.type && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            {errors.type}
                        </p>
                    )}
                </div>

                <div>
                    <label
                        htmlFor="tx-category"
                        className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Kategória
                    </label>
                    <select
                        id="tx-category"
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
                        {categoriesForType.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                                {!category.is_global ? ' (Saját)' : ''}
                            </option>
                        ))}
                    </select>
                    {errors.category_id && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            {errors.category_id}
                        </p>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            htmlFor="tx-amount"
                            className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                        >
                            Összeg (Ft)
                        </label>
                        <input
                            id="tx-amount"
                            type="text"
                            inputMode="decimal"
                            placeholder="pl. 12500 vagy 1250.50"
                            value={data.amount}
                            onChange={(event) =>
                                setData('amount', event.target.value)
                            }
                            required
                            className="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 tabular-nums shadow-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        {errors.amount && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                                {errors.amount}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="tx-date"
                            className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                        >
                            Dátum
                        </label>
                        <input
                            id="tx-date"
                            type="date"
                            value={data.date}
                            onChange={(event) =>
                                setData('date', event.target.value)
                            }
                            required
                            className="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        {errors.date && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                                {errors.date}
                            </p>
                        )}
                    </div>
                </div>

                <div>
                    <label
                        htmlFor="tx-description"
                        className="block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Megjegyzés (opcionális)
                    </label>
                    <input
                        id="tx-description"
                        type="text"
                        maxLength={255}
                        placeholder="pl. Heti bevásárlás"
                        value={data.description}
                        onChange={(event) =>
                            setData('description', event.target.value)
                        }
                        className="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    {errors.description && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            {errors.description}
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
                              ? 'Változások mentése'
                              : 'Tranzakció rögzítése'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
