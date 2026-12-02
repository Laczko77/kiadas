import {
    getThemePreference,
    resolveIsDark,
    setThemePreference,
    syncDocumentTheme,
    THEME_CHANGE_EVENT,
} from '@/utils/theme';
import { useEffect, useState } from 'react';

const MEDIA_QUERY = '(prefers-color-scheme: dark)';

export function useTheme() {
    const [preference, setPreference] = useState(() => getThemePreference());
    const [isDark, setIsDark] = useState(() =>
        resolveIsDark(getThemePreference()),
    );

    useEffect(() => {
        if (typeof window === 'undefined') {
            return undefined;
        }

        const refresh = () => {
            const currentPref = getThemePreference();
            setPreference(currentPref);
            setIsDark(syncDocumentTheme(currentPref));
        };

        const mediaQuery = window.matchMedia
            ? window.matchMedia(MEDIA_QUERY)
            : null;

        refresh();

        mediaQuery?.addEventListener('change', refresh);
        window.addEventListener(THEME_CHANGE_EVENT, refresh);
        window.addEventListener('storage', refresh);

        return () => {
            mediaQuery?.removeEventListener('change', refresh);
            window.removeEventListener(THEME_CHANGE_EVENT, refresh);
            window.removeEventListener('storage', refresh);
        };
    }, []);

    return {
        preference,
        isDark,
        setPreference: setThemePreference,
    };
}

export function useSystemDarkMode() {
    const { isDark } = useTheme();

    return isDark;
}
