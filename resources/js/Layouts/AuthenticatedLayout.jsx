import ThemeToggle from '@/Components/ThemeToggle';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

let chunksPreloaded = false;

const navigation = [
    { name: 'Dashboard', href: '/dashboard', prefix: '/dashboard' },
    { name: 'Tranzakciók', href: '/transactions', prefix: '/transactions' },
    {
        name: 'Költségkeretek & Ismétlődő tételek',
        href: '/budgets',
        prefix: '/budgets',
    },
];

export default function AuthenticatedLayout({ header, children }) {
    const { url, props } = usePage();
    const user = props.auth?.user;
    const flash = props.flash || {};
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [isNavigating, setIsNavigating] = useState(false);

    useEffect(() => {
        const removeStart = router.on('start', (event) => {
            if (!event.detail.visit.prefetch) {
                setIsNavigating(true);
            }
        });
        const removeFinish = router.on('finish', (event) => {
            if (!event.detail.visit.prefetch) {
                setIsNavigating(false);
            }
        });

        return () => {
            removeStart();
            removeFinish();
        };
    }, []);

    useEffect(() => {
        if (chunksPreloaded || typeof window === 'undefined') {
            return undefined;
        }

        const preloadPages = () => {
            chunksPreloaded = true;
            import('../Pages/Dashboard/Index.jsx');
            import('../Pages/Transactions/Index.jsx');
            import('../Pages/Budgets/Index.jsx');
        };

        if (typeof window.requestIdleCallback === 'function') {
            const idleId = window.requestIdleCallback(preloadPages, {
                timeout: 1500,
            });
            return () => window.cancelIdleCallback(idleId);
        }

        const timerId = window.setTimeout(preloadPages, 400);
        return () => window.clearTimeout(timerId);
    }, []);

    const isActive = (prefix) => url.startsWith(prefix);

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <nav className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 items-center justify-between gap-4">
                        <div className="flex items-center gap-8">
                            <Link
                                href="/dashboard"
                                prefetch
                                className="flex items-center gap-2.5 font-bold tracking-tight text-slate-900 dark:text-slate-100"
                            >
                                <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-base font-bold text-white shadow-sm">
                                    K
                                </span>
                                <span className="text-lg">Kiadáskövető</span>
                            </Link>

                            <div className="hidden md:flex md:items-center md:gap-1">
                                {navigation.map((item) => {
                                    const active = isActive(item.prefix);
                                    return (
                                        <Link
                                            key={item.href}
                                            href={item.href}
                                            prefetch
                                            className={`rounded-lg px-3 py-2 text-sm font-medium transition ${
                                                active
                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                                            }`}
                                        >
                                            {item.name}
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="hidden items-center gap-3 md:flex">
                            <ThemeToggle />

                            {user && (
                                <div className="border-l border-slate-200 pl-3 text-right dark:border-slate-800">
                                    <div className="text-sm font-medium text-slate-800 dark:text-slate-200">
                                        {user.name}
                                    </div>
                                    <div className="text-xs text-slate-500 dark:text-slate-400">
                                        {user.email}
                                    </div>
                                </div>
                            )}
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                className="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 dark:hover:text-white"
                            >
                                Kijelentkezés
                            </Link>
                        </div>

                        <div className="flex items-center gap-2 md:hidden">
                            <ThemeToggle />
                            <button
                                type="button"
                                onClick={() =>
                                    setMobileMenuOpen((prev) => !prev)
                                }
                                className="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                                aria-label="Navigációs menü"
                                aria-expanded={mobileMenuOpen}
                            >
                                <svg
                                    className="h-6 w-6"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    strokeWidth="1.5"
                                    stroke="currentColor"
                                >
                                    {mobileMenuOpen ? (
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M6 18L18 6M6 6l12 12"
                                        />
                                    ) : (
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                                        />
                                    )}
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                {mobileMenuOpen && (
                    <div className="border-t border-slate-200 bg-white px-4 py-3 md:hidden dark:border-slate-800 dark:bg-slate-900">
                        <div className="space-y-1">
                            {navigation.map((item) => {
                                const active = isActive(item.prefix);
                                return (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className={`block rounded-lg px-3 py-2 text-sm font-medium ${
                                            active
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                                        }`}
                                    >
                                        {item.name}
                                    </Link>
                                );
                            })}
                        </div>
                        <div className="mt-3 border-t border-slate-200 pt-3 dark:border-slate-800">
                            {user && (
                                <div className="mb-2 px-3">
                                    <div className="text-sm font-medium text-slate-800 dark:text-slate-200">
                                        {user.name}
                                    </div>
                                    <div className="text-xs text-slate-500 dark:text-slate-400">
                                        {user.email}
                                    </div>
                                </div>
                            )}
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                className="block w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                            >
                                Kijelentkezés
                            </Link>
                        </div>
                    </div>
                )}
            </nav>

            {header && (
                <header className="border-b border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div className="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main
                aria-busy={isNavigating}
                className={`mx-auto max-w-7xl px-4 py-8 transition-opacity duration-150 sm:px-6 lg:px-8 ${
                    isNavigating ? 'opacity-65' : 'opacity-100'
                }`}
            >
                {flash.success && (
                    <div className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}
                {flash.error && (
                    <div className="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:border-rose-500/30 dark:bg-rose-950/40 dark:text-rose-200">
                        {flash.error}
                    </div>
                )}
                {children}
            </main>
        </div>
    );
}
