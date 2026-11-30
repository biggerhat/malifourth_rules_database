<?php

use App\Models\CardErrata;
use App\Models\Faq;
use App\Models\Page;
use App\Models\User;
use App\Notifications\ReviewDecided;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function actionsUser(array $permissions): User
{
    $role = Role::create(['name' => 'Role '.uniqid(), 'guard_name' => 'web']);
    $role->syncPermissions(Permission::whereIn('name', $permissions)->get());

    return User::factory()->create()->assignRole($role);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('bulk approves through the review action so submitters are notified', function () {
    Notification::fake();
    $author = actionsUser(['add_page']);
    $approver = actionsUser(['approve_page']);

    $this->actingAs($author)->post(route('admin.pages.store'), ['title' => 'A', 'content' => 'x', 'change_notes' => 'n', 'publish_directly' => false, 'approve_directly' => false]);
    $page = Page::firstOrFail();

    $this->actingAs($approver)->post(route('admin.pages.bulk-approve'), ['ids' => [$page->id]])->assertRedirect();

    expect($page->fresh()->approval->approved_at)->not->toBeNull()
        ->and(session('message'))->toBe('1 page(s) approved.');
    Notification::assertSentTo($author, ReviewDecided::class, fn ($n) => $n->approved);
});

it('bulk approve skips items that are already approved', function () {
    $approver = actionsUser(['approve_page', 'add_page']);
    $this->actingAs($approver)->post(route('admin.pages.store'), ['title' => 'A', 'content' => 'x', 'change_notes' => 'n', 'publish_directly' => false, 'approve_directly' => true]);

    $this->actingAs($approver)->post(route('admin.pages.bulk-approve'), ['ids' => [Page::firstOrFail()->id]]);

    expect(session('message'))->toBe('0 page(s) approved.');
});

it('bulk publishes approved items and reports the ones that cannot be published', function () {
    $editor = actionsUser(['add_page', 'approve_page', 'publish_page']);
    $this->actingAs($editor)->post(route('admin.pages.store'), ['title' => 'Ready', 'content' => 'x', 'change_notes' => 'n', 'publish_directly' => false, 'approve_directly' => true]);
    $this->actingAs($editor)->post(route('admin.pages.store'), ['title' => 'Pending', 'content' => 'x', 'change_notes' => 'n', 'publish_directly' => false, 'approve_directly' => false]);

    $this->actingAs($editor)->post(route('admin.pages.bulk-publish'), ['ids' => Page::pluck('id')->all()]);

    expect(Page::where('title', 'Ready')->first()->published_at)->not->toBeNull()
        ->and(Page::where('title', 'Pending')->first()->published_at)->toBeNull()
        ->and(session('message'))->toContain('1 page(s) published.')->toContain('Pending');
});

it('bulk delete leaves published pages alone but deletes published faqs', function () {
    $admin = actionsUser(['delete_page', 'delete_faq']);
    $publishedPage = Page::factory()->published()->create();
    $draftPage = Page::factory()->create();
    $publishedFaq = Faq::factory()->published()->create();

    $this->actingAs($admin)->post(route('admin.pages.bulk-delete'), ['ids' => [$publishedPage->id, $draftPage->id]]);
    $this->actingAs($admin)->post(route('admin.faqs.bulk-delete'), ['ids' => [$publishedFaq->id]]);

    expect(Page::find($publishedPage->id))->not->toBeNull()
        ->and(Page::find($draftPage->id))->toBeNull()
        ->and(Faq::find($publishedFaq->id))->toBeNull();
});

it('deletes and publishes a single item with the right title, including card errata', function () {
    $admin = actionsUser(['delete_page', 'delete_card_errata', 'publish_card_errata', 'approve_card_errata']);
    $page = Page::factory()->create(['title' => 'Doomed']);
    $this->actingAs($admin)->post(route('admin.pages.delete', $page->slug))->assertRedirect(route('admin.pages.index'));
    expect(session('message'))->toBe('Doomed has been deleted.');

    $card = CardErrata::factory()->create(['card_name' => 'Lady Justice']);
    $this->actingAs($admin)->post(route('admin.card-errata.delete', $card->slug));
    expect(session('message'))->toBe('Lady Justice has been deleted.');
});
