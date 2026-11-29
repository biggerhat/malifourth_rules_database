<?php

use App\Models\User;
use App\Services\WyrdNews\WyrdNews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('sends baseline security headers', function () {
    $response = $this->get('/robots.txt');

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
});

it('keeps private routes out of robots.txt crawling', function () {
    $this->get('/robots.txt')
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /search');
});

it('does not expose admin routes in the guest ziggy payload', function () {
    Http::fake();
    $routes = $this->get(route('index'))->viewData('page')['props']['ziggy']['routes'];

    expect($routes)->toHaveKey('rules.index')->not->toHaveKey('admin.pages.index');
});

it('exposes admin routes in the ziggy payload for authenticated users', function () {
    Http::fake();
    $routes = $this->actingAs(User::factory()->create())->get(route('index'))->viewData('page')['props']['ziggy']['routes'];

    expect($routes)->toHaveKey('admin.pages.index');
});

it('caches wyrd news and survives upstream failure', function () {
    Cache::flush();
    Http::fake(['*' => Http::response('boom', 500)]);

    expect(WyrdNews::fetchLatest())->toBe([]);

    Http::assertSentCount(1);
    WyrdNews::fetchLatest();
    Http::assertSentCount(1);
});

it('sends a report-only CSP and emits the nonce on the inline theme script', function () {
    Http::fake();
    $response = $this->get(route('index'));

    $csp = $response->headers->get('Content-Security-Policy-Report-Only');
    expect($csp)->toContain("default-src 'self'")->and($csp)->toMatch('/nonce-([A-Za-z0-9]{40})/');

    preg_match('/nonce-([A-Za-z0-9]{40})/', $csp, $m);
    $response->assertSee('nonce="'.$m[1].'"', false);
});

it('does not apply the CSP to the api docs', function () {
    $response = $this->get('/docs/api');

    expect($response->headers->get('Content-Security-Policy-Report-Only'))->toBeNull()
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('does not ship a static title element in the root layout (it duplicates the SSR page title)', function () {
    $layout = file_get_contents(resource_path('views/app.blade.php'));

    expect(preg_match('/<title\b/i', $layout))->toBe(0);
});
