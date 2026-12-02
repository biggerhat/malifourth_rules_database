<?php

it('sends the CSP as report-only by default', function () {
    $response = $this->get('/');

    expect($response->headers->has('Content-Security-Policy-Report-Only'))->toBeTrue()
        ->and($response->headers->has('Content-Security-Policy'))->toBeFalse();
});

it('enforces the CSP when configured', function () {
    config(['security.csp_enforce' => true]);

    $response = $this->get('/');

    expect($response->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});
