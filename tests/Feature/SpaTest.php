<?php

use Illuminate\Support\Facades\File;

/*
 * Every page is the web SPA (frontend/, docs/15): each page path answers the
 * built shell, and the PWA files come from the same build. Uses a stand-in
 * build so the test does not depend on running "pnpm --dir frontend build".
 */

beforeEach(function () {
    $this->build = public_path('spa');
    $this->hadBuild = File::isDirectory($this->build);

    if (! $this->hadBuild) {
        File::ensureDirectoryExists($this->build);
        File::put($this->build.'/index.html', '<!doctype html><div id="app"></div>');
        File::put($this->build.'/sw.js', '/* sw */');
        File::put($this->build.'/manifest.webmanifest', '{"start_url":"/"}');
    }
});

afterEach(function () {
    if (! $this->hadBuild) {
        File::deleteDirectory($this->build);
    }
});

it('answers every page path with the SPA shell, never cached', function (string $path) {
    $response = $this->get($path)->assertOk();

    expect($response->headers->get('content-type'))->toContain('text/html')
        ->and($response->headers->get('cache-control'))->toContain('no-store')
        ->and($response->getFile()->getPathname())->toBe(public_path('spa/index.html'));
})->with(['/', '/login', '/register', '/reset-password/abc?email=a%40b.test', '/transactions/12/edit', '/settings/security']);

it('serves the PWA files at the root so the service worker covers every page', function () {
    $sw = $this->get('/sw.js')->assertOk();
    expect($sw->headers->get('content-type'))->toContain('javascript')
        ->and($sw->getFile()->getPathname())->toBe(public_path('spa/sw.js'));

    $this->get('/manifest.webmanifest')->assertOk()->assertHeader('content-type', 'application/manifest+json');
});

it('keeps unknown API paths a JSON 404 and leaves the API alone', function () {
    $this->getJson('/api/v1/does-not-exist')->assertNotFound()->assertJsonStructure(['message']);
    $this->get('/api/v1/does-not-exist')->assertNotFound();
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('does not answer other methods with the SPA', function () {
    $this->post('/transactions')->assertStatus(405);
});

it('answers 404 while the SPA is not built', function () {
    File::move(public_path('spa/index.html'), public_path('spa/index.html.bak'));

    try {
        $this->get('/login')->assertNotFound();
    } finally {
        File::move(public_path('spa/index.html.bak'), public_path('spa/index.html'));
    }
});

it('forwards the migration-time /app links to the same page', function (string $old, string $new) {
    $this->get($old)->assertStatus(301)->assertRedirect($new);
})->with([
    ['/app', '/'],
    ['/app/', '/'],
    ['/app/invitations/abc123', '/invitations/abc123'],
    ['/app/reports?tab=categories&from=2026-10-01', '/reports?from=2026-10-01&tab=categories'],
]);

it('points password managers at the security page for passkeys', function () {
    $this->getJson('/.well-known/passkey-endpoints')
        ->assertOk()
        ->assertExactJson(['enroll' => url('/settings/security'), 'manage' => url('/settings/security')]);
});
