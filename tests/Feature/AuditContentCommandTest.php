<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reports clean and problem content without changing it', function () {
    Page::factory()->published()->create(['content' => 'Fine {{b}}text{{/b}}']);
    $bad = Page::factory()->published()->create(['content' => '{{b}}never closed']);

    $this->artisan('content:audit', ['--only' => 'Page'])
        ->expectsOutputToContain('2 content fields: 1 clean, 1 with problems')
        ->assertSuccessful();

    expect($bad->fresh()->content)->toBe('{{b}}never closed');
});

it('includes soft-deleted history and exports fields for the js round-trip test', function () {
    $old = Page::factory()->published()->create(['content' => 'old {{i}}version{{/i}}']);
    $old->delete();

    $path = sys_get_temp_dir().'/content-audit-'.uniqid().'.json';

    $this->artisan('content:audit', ['--only' => 'Page', '--export' => $path])->assertSuccessful();

    $export = json_decode(file_get_contents($path), true);
    unlink($path);

    expect($export)->toHaveCount(1)
        ->and($export[0])->toMatchArray(['model' => 'Page', 'id' => $old->id, 'field' => 'content']);
});

it('skips soft-deleted history by default and includes it with --all', function () {
    Page::factory()->published()->create(['content' => 'Current {{b}}text{{/b}}']);
    $old = Page::factory()->published()->create(['content' => '{{b}}never closed']);
    $old->delete();

    $this->artisan('content:audit', ['--only' => 'Page'])
        ->expectsOutputToContain('1 content fields: 1 clean, 0 with problems')
        ->assertSuccessful();

    $this->artisan('content:audit', ['--only' => 'Page', '--all' => true])
        ->expectsOutputToContain('2 content fields: 1 clean, 1 with problems')
        ->assertSuccessful();
});
