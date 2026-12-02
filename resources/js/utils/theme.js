const STORAGE_KEY = 'kiadas-theme';
const MEDIA_QUERY = '(prefers-color-scheme: dark)';
export const THEME_CHANGE_EVENT = 'kiadas-theme-change';

export function getThemePreference() {
    if (typeof window === 'undefined') {
        return 'system';
    }

    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'light' || stored === 'dark') {
            return stored;
        }
    } catch {
        // Ignore storage restrictions
    }

    return 'system';
}

export function systemPrefersDark() {
    if (typeof window === 'undefined' || !window.matchMedia) {
        return false;
    }

    return window.matchMedia(MEDIA_QUERY).matches;
}

export function resolveIsDark(preference = getThemePreference()) {
    if (preference === 'dark') {
        return true;
    }
    if (preference === 'light') {
        return false;
    }

    return systemPrefersDark();
}

export function syncDocumentTheme(preference = getThemePreference()) {
    if (typeof document === 'undefined') {
        return false;
    }

    const isDark = resolveIsDark(preference);
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';

    return isDark;
}

export function setThemePreference(nextPreference) {
    if (typeof window === 'undefined') {
        return;
    }

    const normalized =
        nextPreference === 'light' || nextPreference === 'dark'
            ? nextPreference
            : 'system';

    try {
        if (normalized === 'system') {
            window.localStorage.removeItem(STORAGE_KEY);
        } else {
            window.localStorage.setItem(STORAGE_KEY, normalized);
        }
    } catch {
        // Ignore storage restrictions
    }

    syncDocumentTheme(normalized);
    window.dispatchEvent(
        new CustomEvent(THEME_CHANGE_EVENT, { detail: normalized }),
    );
}
