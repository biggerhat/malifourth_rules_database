import { describe, expect, it } from 'vitest';
import { contentStatus } from './review-status';

describe('contentStatus', () => {
    it.each([
        [{ published_at: '2026-01-01', approval: { approved_at: '2026-01-01' } }, 'published'],
        [{ published_at: null, approval: { approved_at: '2026-01-01' } }, 'approved'],
        [{ published_at: null, approval: { approved_at: null, rejected_at: '2026-01-02' } }, 'rejected'],
        [{ published_at: null, approval: { approved_at: null, rejected_at: null } }, 'pending'],
        [{ published_at: null, approval: null }, 'draft'],
        [{}, 'draft'],
    ])('%j -> %s', (row, expected) => expect(contentStatus(row)).toBe(expected));
});
