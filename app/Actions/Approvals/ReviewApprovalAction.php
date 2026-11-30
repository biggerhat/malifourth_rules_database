<?php

namespace App\Actions\Approvals;

use App\Models\Approval;
use App\Models\User;
use App\Notifications\ReviewDecided;
use App\Notifications\ReviewRequested;
use Spatie\Permission\Models\Permission;

class ReviewApprovalAction
{
    public static function approve(Approval $approval, User $reviewer, ?string $internalNotes = null): Approval
    {
        $approval->update([
            'approved_at' => now(),
            'approved_by' => $reviewer->id,
            'internal_notes' => $internalNotes ?? $approval->internal_notes,
        ]);

        self::tellSubmitter($approval, $reviewer, approved: true);

        return $approval;
    }

    public static function reject(Approval $approval, User $reviewer, string $reason): Approval
    {
        $approval->update([
            'approved_at' => null,
            'approved_by' => null,
            'rejected_at' => now(),
            'rejected_by' => $reviewer->id,
            'rejection_reason' => $reason,
        ]);

        self::tellSubmitter($approval, $reviewer, approved: false);

        return $approval;
    }

    /** Ask everyone who can approve this type (other than the submitter) to review it. */
    public static function requestReview(Approval $approval): void
    {
        $permission = 'approve_'.$approval->permissionName();

        if (! $approval->approvable || ! Permission::where('name', $permission)->where('guard_name', 'web')->exists()) {
            return;
        }

        User::permission($permission)
            ->where('id', '!=', $approval->initiated_by)
            ->get()
            ->each(fn (User $user) => $user->notify(new ReviewRequested($approval)));
    }

    private static function tellSubmitter(Approval $approval, User $reviewer, bool $approved): void
    {
        $submitter = $approval->initiatedBy;

        // Nobody needs a notification about their own click.
        if ($submitter && $submitter->id !== $reviewer->id) {
            $submitter->notify(new ReviewDecided($approval->refresh(), $approved));
        }
    }
}
