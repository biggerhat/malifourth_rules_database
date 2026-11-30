<?php

use App\Models\Page;
use App\Support\VersionDiff;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only fields whose readable text changed', function () {
    $old = Page::factory()->create(['title' => 'Movement', 'content' => 'The model moves {{b}}3{{/b}} inches.']);
    $new = Page::factory()->create(['title' => 'Movement', 'content' => 'The model moves {{b}}4{{/b}} inches.']);

    $changes = VersionDiff::between($old, $new);

    expect($changes)->toHaveCount(1)
        ->and($changes[0])->toMatchArray(['key' => 'content', 'before' => 'The model moves 3 inches.', 'after' => 'The model moves 4 inches.']);
});

it('ignores formatting-only differences', function () {
    $old = Page::factory()->create(['content' => 'Plain words']);
    $new = Page::factory()->create(['title' => $old->title, 'content' => '{{b}}Plain{{/b}} words']);

    expect(VersionDiff::between($old, $new))->toBe([]);
});

it('returns nothing when comparing a version with itself', function () {
    $page = Page::factory()->create();

    expect(VersionDiff::between($page, $page))->toBe([]);
});
