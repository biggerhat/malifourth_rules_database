export type ContentStatus = 'draft' | 'pending' | 'rejected' | 'approved' | 'published';

interface StatusSource {
    published_at?: string | null;
    approval?: { approved_at?: string | null; rejected_at?: string | null } | null;
}

/** One status for a content row, from its published date and its approval. Matches the server's Approval::status(). */
export function contentStatus(row: StatusSource): ContentStatus {
    if (row.published_at) return 'published';
    if (!row.approval) return 'draft';
    if (row.approval.approved_at) return 'approved';
    if (row.approval.rejected_at) return 'rejected';
    return 'pending';
}

export const STATUS_FILTERS: { value: ContentStatus | 'all'; label: string }[] = [
    { value: 'all', label: 'All statuses' },
    { value: 'pending', label: 'Needs review' },
    { value: 'rejected', label: 'Changes requested' },
    { value: 'approved', label: 'Ready to publish' },
    { value: 'published', label: 'Published' },
    { value: 'draft', label: 'Draft' },
];
