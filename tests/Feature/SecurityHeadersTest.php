<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

pest()->use(RefreshDatabase::class);

/*
 * The headers every answer carries, and whose address a request is read as.
 */

beforeEach(function () {
    $this->withoutVite();
    provisionTenant('luna');
});

it('carries the headers on every host, and lets another site frame the booking page alone', function (string $host, bool $framed) {
    $url = match ($host) {
        'booking' => tenantUrl('luna', '/'),
        'admin' => tenantUrl('luna', '/admin/login'),
        'console' => consoleUrl('/login'),
        default => centralUrl('/en'),
    };
    $response = $this->get($url);

    $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    expect($response->headers->get('X-Frame-Options'))->toBe($framed ? null : 'SAMEORIGIN')
        ->and(str_contains((string) $response->headers->get('Content-Security-Policy'), 'frame-ancestors'))->toBe(! $framed)
        ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
})->with([
    'the booking page' => ['booking', true],
    'the admin' => ['admin', false],
    'the console' => ['console', false],
    'the site' => ['site', false],
]);

it('keeps a page\'s own stricter Referrer-Policy', function () {
    $this->get(tenantUrl('luna', '/manage/7b7f0e5a-0000-4000-8000-000000000001'))->assertHeader('Referrer-Policy', 'no-referrer');
});

it('reserves its content from the training of models on every host, and leaves a page\'s own noindex alone', function () {
    foreach ([tenantUrl('luna', '/'), tenantUrl('luna', '/admin/login'), consoleUrl('/login'), centralUrl('/')] as $url) {
        $this->get($url)->assertHeader('TDM-Reservation', '1')->assertHeader('X-Robots-Tag', 'noai, noimageai');
    }

    Route::get('/_own', fn () => response('ok', 200, ['X-Robots-Tag' => 'noindex']));
    $this->get(centralUrl('/_own'))->assertHeader('X-Robots-Tag', 'noindex');
});

it('asks for HTTPS from then on over HTTPS', function () {
    $this->get(str_replace('http://', 'https://', consoleUrl('/login')))->assertHeader('Strict-Transport-Security');
});

it('reads the visitor behind Cloudflare by the address it forwards, and anyone else by their own, the host never forwarded', function (string $from, string $read) {
    Route::get('/_who', fn (Request $request): array => [$request->ip(), $request->getHost()]);

    $this->withServerVariables(['REMOTE_ADDR' => $from])
        ->get(centralUrl('/_who'), ['X-Forwarded-For' => '198.51.100.1, 203.0.113.7', 'X-Forwarded-Host' => 'elsewhere.example'])
        ->assertExactJson([$read, parse_url(centralUrl(), PHP_URL_HOST)]);
})->with([
    'Cloudflare' => ['172.64.0.9', '203.0.113.7'],
    'anyone else' => ['192.0.2.4', '192.0.2.4'],
]);
