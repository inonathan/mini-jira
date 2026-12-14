const dayMonth = new Intl.DateTimeFormat('fr-CA', {
    day: 'numeric',
    month: 'long',
    timeZone: 'UTC',
});

const day = new Intl.DateTimeFormat('fr-CA', {
    day: 'numeric',
    timeZone: 'UTC',
});

/** Une date AAAA-MM-JJ lue comme jour civil, sans décalage de fuseau. */
function civil(value: string): Date {
    const [year, month, date] = value.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, date));
}

/** « 1 → 14 décembre », ou « 28 novembre → 14 décembre » à cheval sur deux mois. */
export function dateRange(start: string, end: string): string {
    const from = civil(start);
    const to = civil(end);

    return from.getUTCMonth() === to.getUTCMonth() &&
        from.getUTCFullYear() === to.getUTCFullYear()
        ? `${day.format(from)} → ${dayMonth.format(to)}`
        : `${dayMonth.format(from)} → ${dayMonth.format(to)}`;
}

export function percent(done: number, total: number): number {
    return total === 0 ? 0 : Math.round((done / total) * 100);
}
