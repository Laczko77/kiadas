import ThemeToggle from '@/Components/ThemeToggle';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children, title, subtitle }) {
    return (
        <div className="relative flex min-h-screen flex-col justify-center bg-slate-50 px-4 py-12 sm:px-6 lg:px-8 dark:bg-slate-950">
            <div className="absolute top-4 right-4 sm:top-6 sm:right-6">
                <ThemeToggle />
            </div>

            <div className="sm:mx-auto sm:w-full sm:max-w-md">
                <Link
                    href="/login"
                    className="mx-auto flex w-fit items-center gap-2.5 text-slate-900 dark:text-slate-100"
                >
                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold text-white shadow-sm">
                        K
                    </span>
                    <span className="text-xl font-bold tracking-tight">
                        Kiadáskövető
                    </span>
                </Link>
                {title && (
                    <h1 className="mt-6 text-center text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        {title}
                    </h1>
                )}
                {subtitle && (
                    <p className="mt-2 text-center text-sm text-slate-600 dark:text-slate-400">
                        {subtitle}
                    </p>
                )}
            </div>

            <div className="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
                <div className="rounded-2xl border border-slate-200/80 bg-white px-6 py-8 shadow-sm sm:px-8 dark:border-slate-800 dark:bg-slate-900">
                    {children}
                </div>
            </div>
        </div>
    );
}
