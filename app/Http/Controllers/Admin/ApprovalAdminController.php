<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\PermissionEnum;
use App\Http\Resources\ApprovalResource;
use App\Models\Approval;
use Illuminate\Http\Request;

class ApprovalAdminController extends Controller
{
    public function index(Request $request)
    {
        return inertia('Admin/Approvals/Index', [
            // Only list what this user is actually allowed to approve.
            'approvals' => ApprovalResource::collection(
                Approval::with('approvable')->unapproved()->orderBy('created_at', 'ASC')->get()
                    ->filter(fn (Approval $approval) => $this->canApprove($request, $approval))
                    ->values()
            )->toArray($request),
        ]);
    }

    private function canApprove(Request $request, Approval $approval): bool
    {
        if (! $approval->approvable) {
            return false;
        }

        return (bool) $request->user()?->can('approve_'.PermissionEnum::modelPermissionName(get_class($approval->approvable)));
    }

    public function update(Request $request, Approval $approval)
    {
        $validated = $request->validate([
            'approved' => ['required', 'boolean'],
            'internal_notes' => ['nullable', 'string'],
        ]);
        $approval->loadMissing('approvable');
        abort_unless($this->canApprove($request, $approval), 403);

        $title = $approval->approvable->title ?? '';

        if ($validated['approved']) {
            $approval->update([
                'approved_at' => now(),
                'approved_by' => $request->user()->id,
                'internal_notes' => $validated['internal_notes'] ?? null,
            ]);

            return redirect()->back()->withMessage($title.' has been approved and is ready to be published!');
        }

        return to_route('admin.approvals.index');
    }
}
