import Modal from '@/Components/Modal';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function CategoryManagerModal({ isOpen, onClose, categories }) {
    const [editingCategory, setEditingCategory] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } =
        useForm({
            name: '',
            type: 'expense',
            color: '#0ea5e9',
        });

    const customCategories = categories.filter((c) => !c.is_global);
    const globalCategories = categories.filter((c) => c.is_global);

    const startCreate = () => {
        setEditingCategory(null);
        clearErrors();
        setData({
            name: '',
            type: 'expense',
            color: '#0ea5e9',
        });
    };

    const startEdit = (category) => {
        setEditingCategory(category);
        clearErrors();
        setData({
            name: category.name,
            type: category.type,
            color: category.color,
        });
    };

    const submit = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setEditingCategory(null);
                reset();
            },
        };

        if (editingCategory) {
            put(`/categories/${editingCategory.id}`, options);
        } else {
            post('/categories', options);
        }
    };

    const deleteCategory = (categoryId) => {
        router.delete(`/categories/${categoryId}`, {
            preserveScroll: true,
            onSuccess: () => {
                if (editingCategory?.id === categoryId) {
                    startCreate();
                }
            },
        });
    };

    return (
        <Modal
            isOpen={isOpen}
            onClose={onClose}
            title="Kategóriák kezelése"
            maxWidth="max-w-2xl"
        >
            <div className="space-y-6">
                <form
                    onSubmit={submit}
                    className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/60"
                >
                    <div className="mb-3 flex items-center justify-between">
                        <h3 className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {editingCategory
                                ? `Szerkesztés: ${editingCategory.name}`
                                : 'Új saját kategória létrehozása'}
                        </h3>
                        {editingCategory && (
                            <button
                                type="button"
                                onClick={startCreate}
                                className="cursor-pointer text-xs font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                            >
                                Új létrehozása inkább
                            </button>
                        )}
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-12">
                        <div className="sm:col-span-5">
                            <label
                                htmlFor="cat-name"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Név
                            </label>
                            <input
                                id="cat-name"
                                type="text"
                                maxLength={100}
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="pl. Egészség"
                                required
                                className="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                            />
                            {errors.name && (
                                <p className="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                                    {errors.name}
                                </p>
                            )}
                        </div>

                        <div className="sm:col-span-3">
                            <label
                                htmlFor="cat-type"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Típus
                            </label>
                            <select
                                id="cat-type"
                                value={data.type}
                                onChange={(e) => setData('type', e.target.value)}
                                className="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                            >
                                <option value="expense">Kiadás</option>
                                <option value="income">Bevétel</option>
                            </select>
                            {errors.type && (
                                <p className="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                                    {errors.type}
                                </p>
                            )}
                        </div>

                        <div className="sm:col-span-4">
                            <label
                                htmlFor="cat-color"
                                className="block text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Szín (hex)
                            </label>
                            <div className="mt-1 flex items-center gap-2">
                                <input
                                    type="color"
                                    value={
                                        /^#[0-9a-fA-F]{6}$/.test(data.color)
                                            ? data.color
                                            : '#0ea5e9'
                                    }
                                    onChange={(e) =>
                                        setData('color', e.target.value)
                                    }
                                    className="h-9 w-11 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-900"
                                    aria-label="Színválasztó"
                                />
                                <input
                                    id="cat-color"
                                    type="text"
                                    value={data.color}
                                    onChange={(e) =>
                                        setData('color', e.target.value)
                                    }
                                    placeholder="#0ea5e9"
                                    className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                />
                            </div>
                            {errors.color && (
                                <p className="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                                    {errors.color}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="mt-3 flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className="cursor-pointer rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {processing
                                ? 'Mentés...'
                                : editingCategory
                                  ? 'Kategória frissítése'
                                  : 'Kategória hozzáadása'}
                        </button>
                    </div>
                </form>

                <div>
                    <h3 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Saját kategóriák ({customCategories.length})
                    </h3>
                    {customCategories.length === 0 ? (
                        <p className="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                            Még nem hoztál létre saját kategóriát.
                        </p>
                    ) : (
                        <div className="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                            {customCategories.map((category) => (
                                <div
                                    key={category.id}
                                    className="flex items-center justify-between px-4 py-2.5"
                                >
                                    <div className="flex items-center gap-2.5">
                                        <span
                                            className="h-3.5 w-3.5 rounded-full"
                                            style={{
                                                backgroundColor: category.color,
                                            }}
                                        />
                                        <span className="text-sm font-medium text-slate-800 dark:text-slate-200">
                                            {category.name}
                                        </span>
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                                category.type === 'income'
                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                    : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                                            }`}
                                        >
                                            {category.type === 'income'
                                                ? 'Bevétel'
                                                : 'Kiadás'}
                                        </span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => startEdit(category)}
                                            className="cursor-pointer text-xs font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                                        >
                                            Szerkesztés
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                deleteCategory(category.id)
                                            }
                                            className="cursor-pointer text-xs font-medium text-rose-600 hover:text-rose-800 dark:text-rose-400 dark:hover:text-rose-300"
                                        >
                                            Törlés
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div>
                    <h3 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Alapértelmezett globális kategóriák (csak olvasható)
                    </h3>
                    <div className="flex flex-wrap gap-2">
                        {globalCategories.map((category) => (
                            <span
                                key={category.id}
                                className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                            >
                                <span
                                    className="h-2.5 w-2.5 rounded-full"
                                    style={{ backgroundColor: category.color }}
                                />
                                {category.name}
                            </span>
                        ))}
                    </div>
                </div>
            </div>
        </Modal>
    );
}
