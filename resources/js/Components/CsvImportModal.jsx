import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

export default function CsvImportModal({ isOpen, onClose }) {
    const fileInputRef = useRef(null);
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            file: null,
        });

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        clearErrors();
        reset();
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    }, [isOpen]);

    const rowErrors = Array.isArray(errors.rows)
        ? errors.rows
        : errors.rows
          ? [errors.rows]
          : [];

    const submit = (event) => {
        event.preventDefault();

        post('/transactions/import', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Modal
            isOpen={isOpen}
            onClose={onClose}
            title="Tranzakciók importálása (.csv)"
            maxWidth="max-w-lg"
        >
            <form onSubmit={submit} className="space-y-4">
                <div className="rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 text-xs text-slate-600">
                    <p className="font-semibold text-slate-800">
                        Elvárt CSV fejléc és formátum:
                    </p>
                    <pre className="mt-2 overflow-x-auto rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-[11px] text-slate-800">
                        {`date,type,category,amount,description\n2026-12-01,expense,Élelmiszer,12500.00,Heti bevásárlás`}
                    </pre>
                    <p className="mt-2 leading-relaxed">
                        Hibás sor esetén a teljes importálás visszagördül, így
                        nem marad félkész adat az adatbázisban.
                    </p>
                </div>

                <div>
                    <label
                        htmlFor="csv-import-file"
                        className="block text-sm font-medium text-slate-700"
                    >
                        CSV fájl kiválasztása
                    </label>
                    <input
                        ref={fileInputRef}
                        id="csv-import-file"
                        type="file"
                        accept=".csv,text/csv"
                        onChange={(event) => {
                            clearErrors();
                            setData('file', event.target.files?.[0] ?? null);
                        }}
                        required
                        className="mt-1.5 block w-full cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                    />
                    {errors.file && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600">
                            {errors.file}
                        </p>
                    )}
                </div>

                {rowErrors.length > 0 && (
                    <div className="max-h-44 overflow-y-auto rounded-xl border border-rose-200 bg-rose-50/70 p-3 text-xs text-rose-800">
                        <p className="font-semibold">
                            Soronkénti hibák a fájlban:
                        </p>
                        <ul className="mt-1.5 list-disc space-y-1 pl-4">
                            {rowErrors.map((msg, index) => (
                                <li key={`${index}-${msg}`}>{msg}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        onClick={onClose}
                        className="cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Mégse
                    </button>
                    <button
                        type="submit"
                        disabled={processing || !data.file}
                        className="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {processing ? 'Importálás...' : 'CSV importálása'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
