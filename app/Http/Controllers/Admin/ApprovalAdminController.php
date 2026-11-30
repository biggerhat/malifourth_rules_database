<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Approvals\ReviewApprovalAction;
use App\Enums\ApprovablesEnum;
use App\Enums\MessageTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Services\ContentBuilder\ContentBuilder;
use App\Support\ContentFields;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApprovalAdminController extends Controller
{
    /**
     * The review queue: everything that has been submitted but not yet published, split into the
     * lists a person actually works from. Each list is limited to what this user may act on.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $open = Approval::with(['approvable', 'initiatedBy', 'approvedBy', 'rejectedBy'])
            ->orderBy('created_at')
            ->get()
            ->filter(fn (Approval $approval) => $approval->approvable && ! $approval->approvable->published_at)
            ->values();

        $rows = fn (Collection $items) => $items->map(fn (Approval $approval) => $this->row($request, $approval))->values()->all();

        $queue = [
            'review' => $rows($open->filter(fn (Approval $a) => $a->status() === Approval::STATUS_PENDING && $this->can($request, 'approve', $a))),
            'changes' => $rows($open->filter(fn (Approval $a) => $a->status() === Approval::STATUS_REJECTED
                && ($a->initiated_by === $user->id || $this->can($request, 'approve', $a) || $this->can($request, 'edit', $a)))),
            'ready' => $rows($open->filter(fn (Approval $a) => $a->status() === Approval::STATUS_APPROVED && $this->can($request, 'publish', $a))),
            'mine' => $rows($open->filter(fn (Approval $a) => $a->initiated_by === $user->id)),
        ];

        return inertia('Admin/Approvals/Index', [
            'queue' => $queue,
            'notifications' => $user->notifications()->latest()->limit(15)->get()->map(fn ($n) => [
                'id' => $n->id,
                'data' => $n->data,
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ]),
        ]);
    }

    public function show(Request $request, Approval $approval)
    {
        $approval->loadMissing(['approvable', 'initiatedBy', 'approvedBy', 'rejectedBy']);
        abort_unless($approval->approvable, 404);

        $canView = $approval->initiated_by === $request->user()->id
            || $this->can($request, 'approve', $approval)
            || $this->can($request, 'publish', $approval)
            || $this->can($request, 'edit', $approval)
            || $this->can($request, 'view', $approval);
        abort_unless($canView, 403);

        $approvable = $approval->approvable;
        $previous = method_exists($approvable, 'previousVersion') ? $approvable->previousVersion()->withTrashed()->first() : null;

        $fields = collect(ContentFields::reviewable(get_class($approvable)))
            ->filter(fn (string $field) => array_key_exists($field, $approvable->getAttributes()))
            ->map(function (string $field) use ($approvable, $previous) {
                $after = (string) ($approvable->{$field} ?? '');
                $before = $previous ? (string) ($previous->{$field} ?? '') : null;

                return [
                    'key' => $field,
                    'label' => Str::headline($field),
                    'before' => $before,
                    'after' => $after,
                    'changed' => $before === null ? $after !== '' : $before !== $after,
                ];
            })
            ->values();

        return inertia('Admin/Approvals/Show', [
            'approval' => $this->row($request, $approval) + [
                'change_notes' => $approval->change_notes ? (new ContentBuilder($approval->change_notes))->getFullyHydratedContent() : [],
                'is_published' => (bool) $approvable->published_at,
                'is_new' => ! $previous,
            ],
            'fields' => $fields,
        ]);
    }

    public function update(Request $request, Approval $approval)
    {
        $validated = $request->validate([
            'approved' => ['required', 'boolean'],
            'internal_notes' => ['nullable', 'string'],
            'reason' => [Rule::requiredIf(fn () => ! $request->boolean('approved')), 'nullable', 'string', 'max:2000'],
        ]);
        $approval->loadMissing('approvable');
        abort_unless($this->can($request, 'approve', $approval), 403);
        abort_if($approval->approvable->published_at, 422, 'This version has already been published.');

        $title = $approval->approvableTitle();

        if ($validated['approved']) {
            ReviewApprovalAction::approve($approval, $request->user(), $validated['internal_notes'] ?? null);

            return to_route('admin.approvals.index')->withMessage($title.' has been approved and is ready to be published!');
        }

        ReviewApprovalAction::reject($approval, $request->user(), $validated['reason']);

        return to_route('admin.approvals.index')->withMessage('Changes requested on '.$title.'.');
    }

    /** Publish several approved items at once. Each is checked against its own `publish_<type>` permission. */
    public function publish(Request $request)
    {
        $validated = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);

        $count = 0;
        $errors = [];

        foreach (Approval::with('approvable')->whereIn('id', $validated['ids'])->get() as $approval) {
            if (! $approval->approvable || ! $this->can($request, 'publish', $approval)) {
                $errors[] = ($approval->approvable ? $approval->approvableTitle() : "#{$approval->id}").': not allowed';

                continue;
            }

            try {
                $approval->approvable->publish($request->user());
                $count++;
            } catch (\Exception $exception) {
                $errors[] = $approval->approvableTitle().': '.$exception->getMessage();
            }
        }

        $message = "{$count} item(s) published.".($errors ? ' Problems: '.implode('; ', $errors) : '');

        return $errors
            ? to_route('admin.approvals.index')->withMessage($message, MessageTypeEnum::destructive)
            : to_route('admin.approvals.index')->withMessage($message);
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->back();
    }

    private function can(Request $request, string $action, Approval $approval): bool
    {
        $name = $approval->permissionName();

        return $name !== null && (bool) $request->user()?->can("{$action}_{$name}");
    }

    /** @return array<string, mixed> */
    private function row(Request $request, Approval $approval): array
    {
        $type = ApprovablesEnum::fromClass(get_class($approval->approvable));
        $status = $approval->status();
        $reviewer = $status === Approval::STATUS_APPROVED ? $approval->approvedBy : $approval->rejectedBy;

        return [
            'id' => $approval->id,
            'title' => ContentBuilder::toPlainText($approval->approvableTitle()),
            'type' => $approval->approvableType(),
            'model' => $approval->permissionName(),
            'status' => $status,
            'submitted_by' => $approval->initiatedBy?->name,
            'submitted_at' => $approval->created_at,
            'reviewed_by' => $reviewer?->name,
            'reviewed_at' => $status === Approval::STATUS_APPROVED ? $approval->approved_at : $approval->rejected_at,
            'rejection_reason' => $approval->rejection_reason,
            'change_notes_text' => ContentBuilder::toPlainText($approval->change_notes ?? ''),
            'internal_notes' => $approval->internal_notes,
            'is_mine' => $approval->initiated_by === $request->user()->id,
            'self_approved' => $status === Approval::STATUS_APPROVED && $approval->approved_by === $approval->initiated_by,
            'can_approve' => $this->can($request, 'approve', $approval),
            'can_publish' => $this->can($request, 'publish', $approval),
            'edit_url' => $this->can($request, 'edit', $approval) ? route($type->routePrefix().'.edit', $approval->approvable->slug ?? $approval->approvable->id) : null,
        ];
    }
}
