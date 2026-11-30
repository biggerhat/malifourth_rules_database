import { describe, expect, it } from 'vitest';
import { timeAgo } from './time';

const now = new Date('2026-11-30T12:00:00Z');

describe('timeAgo', () => {
    it.each([
        ['2026-11-30T11:59:40Z', 'just now'],
        ['2026-11-30T11:55:00Z', '5 minutes ago'],
        ['2026-11-30T11:00:00Z', '1 hour ago'],
        ['2026-11-28T12:00:00Z', '2 days ago'],
    ])('%s -> %s', (value, expected) => expect(timeAgo(value, now)).toBe(expected));

    it('handles empty values', () => expect(timeAgo(null)).toBe(''));
});
