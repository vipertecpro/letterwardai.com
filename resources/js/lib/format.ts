export function formatBytes(bytes: number): string {
    if (bytes === 0) {
        return '0 B';
    }

    const units = ['B', 'KB', 'MB', 'GB'];
    const index = Math.min(
        Math.floor(Math.log(bytes) / Math.log(1024)),
        units.length - 1,
    );

    return `${(bytes / 1024 ** index).toFixed(index === 0 ? 0 : 1)} ${units[index]}`;
}

export function formatDateTime(value?: string | null): string {
    if (!value) {
        return 'Not yet';
    }

    return new Intl.DateTimeFormat('en-US', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

export function formatRelativeTime(value?: string | null): string {
    if (!value) {
        return 'just now';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return 'just now';
    }

    const seconds = Math.round((date.getTime() - Date.now()) / 1000);
    const absoluteSeconds = Math.abs(seconds);

    if (absoluteSeconds < 45) {
        return 'just now';
    }

    const thresholds: [unit: Intl.RelativeTimeFormatUnit, seconds: number][] = [
        ['year', 31_536_000],
        ['month', 2_592_000],
        ['week', 604_800],
        ['day', 86_400],
        ['hour', 3_600],
        ['minute', 60],
    ];

    const formatter = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
    const [unit, unitSeconds] =
        thresholds.find(([, threshold]) => absoluteSeconds >= threshold) ??
        thresholds[thresholds.length - 1];
    const amount = Math.round(seconds / unitSeconds);

    if (unit === 'minute' && amount === -1) {
        return 'a minute ago';
    }

    if (unit === 'minute' && amount === 1) {
        return 'in a minute';
    }

    return formatter.format(amount, unit);
}

export function formatDate(value?: string | null): string {
    if (!value) {
        return 'Not set';
    }

    return new Intl.DateTimeFormat('en-US', {
        dateStyle: 'medium',
    }).format(new Date(value));
}

export function formatMoney(amount?: number | null, currency = 'INR'): string {
    if (amount === null || amount === undefined) {
        return 'Custom';
    }

    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(amount);
}
