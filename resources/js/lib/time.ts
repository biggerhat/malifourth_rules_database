/** "3 days ago" style label for a timestamp; falls back to the date for anything older than a month. */
export function timeAgo(value: string | Date | null | undefined, now: Date = new Date()): string {
    if (!value) return '';
    const date = new Date(value);
    const seconds = Math.round((now.getTime() - date.getTime()) / 1000);

    if (seconds < 60) return 'just now';
    const units: [number, string][] = [
        [60, 'minute'],
        [3600, 'hour'],
        [86400, 'day'],
    ];
    for (let i = units.length - 1; i >= 0; i--) {
        const [size, name] = units[i];
        if (seconds >= size) {
            const n = Math.floor(seconds / size);
            if (name === 'day' && n > 30) break;
            return `${n} ${name}${n === 1 ? '' : 's'} ago`;
        }
    }
    return date.toLocaleDateString();
}
