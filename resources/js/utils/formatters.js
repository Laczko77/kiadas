const SHORT_MONTHS_HU = [
    'jan',
    'feb',
    'már',
    'ápr',
    'máj',
    'jún',
    'júl',
    'aug',
    'szep',
    'okt',
    'nov',
    'dec',
];

const FULL_MONTHS_HU = [
    'január',
    'február',
    'március',
    'április',
    'május',
    'június',
    'július',
    'augusztus',
    'szeptember',
    'október',
    'november',
    'december',
];

export function formatMonthShortHu(ym, index = -1) {
    const parts = String(ym).split('-');
    if (parts.length !== 2) {
        return ym;
    }

    const year = parts[0];
    const monthIdx = Number.parseInt(parts[1], 10) - 1;
    const label = SHORT_MONTHS_HU[monthIdx] ?? parts[1];

    if (index === 0 || monthIdx === 0) {
        return `'${year.slice(2)} ${label}`;
    }

    return label;
}

export function formatMonthFullHu(ym) {
    const parts = String(ym).split('-');
    if (parts.length !== 2) {
        return ym;
    }

    const year = parts[0];
    const monthIdx = Number.parseInt(parts[1], 10) - 1;
    const label = FULL_MONTHS_HU[monthIdx] ?? parts[1];

    return `${year}. ${label}`;
}

export function formatPercentHu(value) {
    if (value === null || value === undefined || Number.isNaN(Number(value))) {
        return '0,0%';
    }

    return `${Number(value).toFixed(1).replace('.', ',')}%`;
}

export function formatCompactCurrencyAxis(majorFt) {
    const num = Number(majorFt);
    if (!Number.isFinite(num) || num === 0) {
        return '0 Ft';
    }

    const sign = num < 0 ? '-' : '';
    const abs = Math.abs(num);

    if (abs >= 1_000_000) {
        const millions = (abs / 1_000_000).toFixed(abs % 1_000_000 === 0 ? 0 : 1);
        return `${sign}${millions.replace('.', ',')} M Ft`;
    }

    if (abs >= 1_000) {
        const thousands = Math.round(abs / 1_000);
        return `${sign}${thousands} e Ft`;
    }

    return `${sign}${Math.round(abs)} Ft`;
}
