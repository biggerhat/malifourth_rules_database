<?php

use App\Models\Page;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function userWith(array $permissions): User
{
    $role = Role::create(['name' => 'Role '.uniqid(), 'guard_name' => 'web']);
    $role->syncPermissions(Permission::whereIn('name', $permissions)->get());

    return User::factory()->create()->assignRole($role);
}

function pageAttributes(array $overrides = []): array
{
    return array_merge([
        'title' => 'Line of Sight',
        'content' => 'Body.',
        'book_page_numbers' => null,
        'internal_notes' => null,
        'change_notes' => 'Initial version',
        'batch_id' => null,
        'publish_directly' => false,
        'approve_directly' => false,
    ], $overrides);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('has no public registration', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])->assertStatus(404);
});

it('does not let a user without approve permission approve anything', function () {
    $author = userWith(['add_page', 'view_page']);
    $this->actingAs($author)->post(route('admin.pages.store'), pageAttributes());
    $approval = Page::latest('id')->firstOrFail()->approval;

    $nobody = User::factory()->create();
    $this->actingAs($nobody)->post(route('admin.approvals.update', $approval), ['approved' => true])->assertForbidden();

    $viewerOnly = userWith(['view_page', 'edit_page']);
    $this->actingAs($viewerOnly)->post(route('admin.approvals.update', $approval), ['approved' => true])->assertForbidden();

    expect($approval->fresh()->approved_at)->toBeNull();
});

it('only lets a user approve the content types they hold approve permission for', function () {
    $author = userWith(['add_page']);
    $this->actingAs($author)->post(route('admin.pages.store'), pageAttributes());
    $approval = Page::latest('id')->firstOrFail()->approval;

    $sectionApprover = userWith(['approve_section']);
    $this->actingAs($sectionApprover)->post(route('admin.approvals.update', $approval), ['approved' => true])->assertForbidden();

    $pageApprover = userWith(['approve_page']);
    $this->actingAs($pageApprover)->post(route('admin.approvals.update', $approval), ['approved' => true])->assertRedirect();

    expect($approval->fresh()->approved_at)->not->toBeNull();
});

it('only lists approvals the user is allowed to approve', function () {
    $this->actingAs(userWith(['add_page']))->post(route('admin.pages.store'), pageAttributes());

    $this->actingAs(userWith(['approve_section']))->get(route('admin.approvals.index'))
        ->assertInertia(fn ($page) => $page->where('queue.review', [])->where('queue.mine', []));

    $this->actingAs(userWith(['approve_page']))->get(route('admin.approvals.index'))
        ->assertInertia(fn ($page) => $page->has('queue.review', 1));
});

it('ignores approve/publish "directly" flags for users without those permissions', function () {
    $contributor = userWith(['add_page', 'edit_page', 'view_page']);

    $this->actingAs($contributor)->post(route('admin.pages.store'), pageAttributes(['approve_directly' => true, 'publish_directly' => true]));

    $page = Page::latest('id')->firstOrFail();
    expect($page->published_at)->toBeNull()
        ->and($page->approval->approved_at)->toBeNull();
});

it('honours the "directly" flags when the user holds the permissions', function () {
    $editor = userWith(['add_page', 'approve_page', 'publish_page']);

    $this->actingAs($editor)->post(route('admin.pages.store'), pageAttributes(['approve_directly' => true, 'publish_directly' => true]));

    expect(Page::latest('id')->firstOrFail()->published_at)->not->toBeNull();
});

it('protects the list endpoints', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.pages.list'))->assertForbidden();
    $this->actingAs(userWith(['edit_page']))->get(route('admin.pages.list'))->assertOk();
});

it('keeps a page in place in the table of contents when it is edited', function () {
    $editor = userWith(['add_page', 'edit_page', 'approve_page', 'publish_page']);
    $direct = ['approve_directly' => true, 'publish_directly' => true];

    $this->actingAs($editor)->post(route('admin.pages.store'), pageAttributes(['title' => 'A'] + $direct));
    $this->actingAs($editor)->post(route('admin.pages.store'), pageAttributes(['title' => 'B'] + $direct));
    $a = Page::where('title', 'A')->firstOrFail();
    expect($a->page_number)->toBe(1);

    $this->actingAs($editor)->post(route('admin.pages.update', $a->slug), pageAttributes(['title' => 'A', 'content' => 'edited'] + $direct));

    $latestA = Page::published()->whereNull('newest')->where('title', 'A')->firstOrFail();
    expect($latestA->content)->toContain('edited')->and($latestA->page_number)->toBe(1);
});
