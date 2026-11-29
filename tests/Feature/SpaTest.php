<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

/*
 * The web SPA is served under /app (docs/18 §4): every page path answers the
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
        File::put($this->build.'/manifest.webmanifest', '{"start_url":"/app/"}');
    }
});

afterEach(function () {
    if (! $this->hadBuild) {
        File::deleteDirectory($this->build);
    }
});

it('answers every page path under /app with the SPA shell, never cached', function (string $path) {
    $response = $this->get($path)->assertOk();

    expect($response->headers->get('content-type'))->toContain('text/html')
        ->and($response->headers->get('cache-control'))->toContain('no-store')
        ->and($response->getFile()->getPathname())->toBe(public_path('spa/index.html'));
})->with(['/app', '/app/', '/app/login', '/app/register', '/app/transactions/12/edit']);

it('serves the PWA files under /app so the service worker covers the pages', function () {
    $sw = $this->get('/app/sw.js')->assertOk();
    expect($sw->headers->get('content-type'))->toContain('javascript')
        ->and($sw->getFile()->getPathname())->toBe(public_path('spa/sw.js'));

    $this->get('/app/manifest.webmanifest')->assertOk()->assertHeader('content-type', 'application/manifest+json');
});

it('does not touch the old pages and the API', function () {
    $this->get('/register')->assertOk()->assertSee('data-page', false);
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('answers 404 while the SPA is not built', function () {
    File::move(public_path('spa/index.html'), public_path('spa/index.html.bak'));

    try {
        $this->get('/app/login')->assertNotFound();
    } finally {
        File::move(public_path('spa/index.html.bak'), public_path('spa/index.html'));
    }
});

it('forwards old family addresses to the SPA (onboarding, invitation links in sent emails)', function (string $old, string $new) {
    $this->get($old)->assertRedirect($new);
})->with([
    ['/onboarding', '/app/onboarding'],
    ['/invitations/abc123', '/app/invitations/abc123'],
]);

it('forwards the old settings pages to the SPA', function (string $old, string $new) {
    $this->get($old)->assertRedirect($new);
})->with([
    ['/settings', '/app/settings/profile'],
    ['/settings/profile', '/app/settings/profile'],
    ['/settings/appearance', '/app/settings/profile'],
    ['/settings/security', '/app/settings/security'],
    ['/settings/api-tokens', '/app/settings/api-tokens'],
]);

it('points password managers at the SPA security page for passkeys', function () {
    $this->getJson('/.well-known/passkey-endpoints')
        ->assertOk()
        ->assertExactJson(['enroll' => url('/app/settings/security'), 'manage' => url('/app/settings/security')]);
});

it('forwards the old reports page to the SPA with its filter', function () {
    $user = User::factory()->create();
    createFamily($user);

    $this->actingAs($user)
        ->get('/reports?tab=categories&from=2026-10-01&to=2026-10-31')
        ->assertRedirect('/app/reports?from=2026-10-01&tab=categories&to=2026-10-31');
});
