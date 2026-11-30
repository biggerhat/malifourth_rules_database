export type ReviewStatus = 'pending' | 'rejected' | 'approved';

export interface ReviewRow {
    id: number;
    title: string;
    type: string;
    model: string;
    status: ReviewStatus;
    submitted_by: string | null;
    submitted_at: string;
    reviewed_by: string | null;
    reviewed_at: string | null;
    rejection_reason: string | null;
    change_notes_text: string;
    internal_notes: string | null;
    is_mine: boolean;
    self_approved: boolean;
    can_approve: boolean;
    can_publish: boolean;
    edit_url: string | null;
}

export interface ReviewField {
    key: string;
    label: string;
    before: string | null;
    after: string;
    changed: boolean;
}

export interface WorkflowNotification {
    id: string;
    data: {
        kind: 'review_requested' | 'approved' | 'changes_requested';
        approval_id: number;
        title: string;
        type: string;
        by: string | null;
        reason: string | null;
        url: string;
    };
    read_at: string | null;
    created_at: string;
}

/** One field's readable-text difference between an older published version and the current one. */
export interface VersionChange {
    key: string;
    label: string;
    before: string;
    after: string;
}
