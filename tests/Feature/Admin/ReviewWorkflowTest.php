<?php

use App\Models\Page;
use App\Models\User;
use App\Notifications\ReviewDecided;
use App\Notifications\ReviewRequested;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function reviewer(array $permissions): User
{
    $role = Role::create(['name' => 'Role '.uniqid(), 'guard_name' => 'web']);
    $role->syncPermissions(Permission::whereIn('name', $permissions)->get());

    return User::factory()->create()->assignRole($role);
}

function submitPage(User $author, array $overrides = []): Page
{
    test()->actingAs($author)->post(route('admin.pages.store'), array_merge([
        'title' => 'Line of Sight',
        'content' => 'Body.',
        'book_page_numbers' => null,
        'internal_notes' => null,
        'change_notes' => 'Initial version',
        'batch_id' => null,
        'publish_directly' => false,
        'approve_directly' => false,
    ], $overrides));

    return Page::latest('id')->firstOrFail();
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('requires a reason to request changes and records who asked and why', function () {
    $author = reviewer(['add_page', 'edit_page']);
    $approver = reviewer(['approve_page']);
    $approval = submitPage($author)->approval;

    $this->actingAs($approver)->post(route('admin.approvals.update', $approval), ['approved' => false])
        ->assertSessionHasErrors('reason');
    expect($approval->fresh()->status())->toBe('pending');

    $this->actingAs($approver)->post(route('admin.approvals.update', $approval), ['approved' => false, 'reason' => 'Cite the page number.'])
        ->assertRedirect(route('admin.approvals.index'));

    $approval->refresh();
    expect($approval->status())->toBe('rejected')
        ->and($approval->rejection_reason)->toBe('Cite the page number.')
        ->and($approval->rejected_by)->toBe($approver->id)
        ->and($approval->approved_at)->toBeNull();
});

it('shows the author the change request and clears it when they resubmit', function () {
    $author = reviewer(['add_page', 'edit_page', 'view_page']);
    $approver = reviewer(['approve_page']);
    $page = submitPage($author);
    $this->actingAs($approver)->post(route('admin.approvals.update', $page->approval), ['approved' => false, 'reason' => 'Fix typo']);

    $this->actingAs($author)->get(route('admin.approvals.index'))
        ->assertInertia(fn ($inertia) => $inertia->has('queue.changes', 1)->where('queue.changes.0.rejection_reason', 'Fix typo'));

    $this->actingAs($author)->post(route('admin.pages.update', $page->slug), [
        'title' => 'Line of Sight', 'content' => 'Fixed.', 'book_page_numbers' => null, 'internal_notes' => null,
        'change_notes' => 'Typo', 'batch_id' => null, 'publish_directly' => false, 'approve_directly' => false,
    ]);

    expect($page->fresh()->approval->status())->toBe('pending');
    $this->actingAs($author)->get(route('admin.approvals.index'))
        ->assertInertia(fn ($inertia) => $inertia->where('queue.changes', [])->has('queue.mine', 1));
});

it('lets someone with approve permission approve their own submission and flags it', function () {
    $both = reviewer(['add_page', 'approve_page', 'publish_page']);
    $page = submitPage($both);

    $this->actingAs($both)->post(route('admin.approvals.update', $page->approval), ['approved' => true])->assertRedirect();

    $this->actingAs($both)->get(route('admin.approvals.index'))
        ->assertInertia(fn ($inertia) => $inertia->where('queue.ready.0.self_approved', true));
});

it('approving clears an earlier change request', function () {
    $author = reviewer(['add_page']);
    $approver = reviewer(['approve_page']);
    $approval = submitPage($author)->approval;
    $this->actingAs($approver)->post(route('admin.approvals.update', $approval), ['approved' => false, 'reason' => 'No']);
    $this->actingAs($approver)->post(route('admin.approvals.update', $approval), ['approved' => true]);

    $approval->refresh();
    expect($approval->status())->toBe('approved')->and($approval->rejection_reason)->toBeNull()->and($approval->rejected_at)->toBeNull();
});

it('notifies approvers on submission and the author on a decision, but not the actor', function () {
    Notification::fake();
    $author = reviewer(['add_page', 'approve_page']);
    $approver = reviewer(['approve_page']);
    $unrelated = reviewer(['approve_section']);

    $page = submitPage($author);

    Notification::assertSentTo($approver, ReviewRequested::class);
    Notification::assertNotSentTo($author, ReviewRequested::class);
    Notification::assertNotSentTo($unrelated, ReviewRequested::class);

    $this->actingAs($approver)->post(route('admin.approvals.update', $page->approval), ['approved' => false, 'reason' => 'Why']);
    Notification::assertSentTo($author, ReviewDecided::class, fn ($n) => ! $n->approved);

    $this->actingAs($author)->post(route('admin.approvals.update', $page->approval->fresh()), ['approved' => true]);
    Notification::assertNotSentTo($author, fn (ReviewDecided $n) => $n->approved);
});

it('does not notify anyone when a change is approved directly', function () {
    Notification::fake();
    $approver = reviewer(['approve_page']);
    $editor = reviewer(['add_page', 'approve_page']);

    submitPage($editor, ['approve_directly' => true]);

    Notification::assertNothingSent();
});

it('builds the review screen with a before/after for changed fields', function () {
    $editor = reviewer(['add_page', 'edit_page', 'approve_page', 'publish_page', 'view_page']);
    $first = submitPage($editor, ['content' => 'Old body', 'approve_directly' => true, 'publish_directly' => true]);

    $this->actingAs($editor)->post(route('admin.pages.update', $first->slug), [
        'title' => 'Line of Sight', 'content' => 'New body', 'book_page_numbers' => null, 'internal_notes' => null,
        'change_notes' => 'Reworded', 'batch_id' => null, 'publish_directly' => false, 'approve_directly' => false,
    ]);
    $draft = Page::whereNull('published_at')->firstOrFail();

    $this->actingAs($editor)->get(route('admin.approvals.show', $draft->approval))
        ->assertOk()
        ->assertInertia(fn ($inertia) => $inertia
            ->where('approval.is_new', false)
            ->where('fields', fn ($fields) => collect($fields)->firstWhere('key', 'content')['before'] === 'Old body'
                && collect($fields)->firstWhere('key', 'content')['after'] === 'New body'
                && collect($fields)->firstWhere('key', 'content')['changed'] === true
                && collect($fields)->firstWhere('key', 'title')['changed'] === false));
});

it('keeps the review screen private to people involved with that type', function () {
    $author = reviewer(['add_page']);
    $page = submitPage($author);
    $stranger = reviewer(['approve_section']);

    $this->actingAs($stranger)->get(route('admin.approvals.show', $page->approval))->assertForbidden();
    $this->actingAs($author)->get(route('admin.approvals.show', $page->approval))->assertOk();
});

it('publishes several approved items at once, checking each permission', function () {
    $editor = reviewer(['add_page', 'approve_page', 'publish_page']);
    $a = submitPage($editor, ['title' => 'A', 'approve_directly' => true]);
    $b = submitPage($editor, ['title' => 'B']); // not approved yet

    $this->actingAs($editor)->post(route('admin.approvals.publish'), ['ids' => [$a->approval->id, $b->approval->id]])->assertRedirect();

    expect($a->fresh()->published_at)->not->toBeNull()->and($b->fresh()->published_at)->toBeNull();

    $noPublish = reviewer(['add_page', 'approve_page']);
    $c = submitPage($noPublish, ['title' => 'C', 'approve_directly' => true]);
    $this->actingAs($noPublish)->post(route('admin.approvals.publish'), ['ids' => [$c->approval->id]]);
    expect($c->fresh()->published_at)->toBeNull();
});

it('shares review and unread counts with admins', function () {
    $author = reviewer(['add_page']);
    $approver = reviewer(['approve_page']);
    submitPage($author);

    $this->actingAs($approver)->get(route('admin.approvals.index'))
        ->assertInertia(fn ($inertia) => $inertia->where('workflow.review', 1)->where('workflow.unread', 1));

    $this->actingAs($approver)->post(route('admin.approvals.notifications.read'));
    expect($approver->fresh()->unreadNotifications)->toHaveCount(0);
});

it('gives the edit form the change request and who made it', function () {
    $author = reviewer(['add_page', 'edit_page', 'view_page']);
    $approver = reviewer(['approve_page']);
    $page = submitPage($author);
    $this->actingAs($approver)->post(route('admin.approvals.update', $page->approval), ['approved' => false, 'reason' => 'Needs a source']);

    $this->actingAs($author)->get(route('admin.pages.edit', $page->slug))
        ->assertInertia(fn ($inertia) => $inertia
            ->where('page.approval.rejection_reason', 'Needs a source')
            ->where('page.approval.rejected_by.name', $approver->name));
});
