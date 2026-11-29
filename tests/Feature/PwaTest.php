<?php

/*
| Installable PWA (docs/07 §1, docs/15 §13): the manifest, service worker and
| offline page ship with the web SPA (frontend/public) and are served at the
| root (SpaController), so the app covers every page.
*/

function spaPublic(string $file): string
{
    return base_path('frontend/public/'.$file);
}

it('ships a valid web app manifest scoped to the whole site, with existing icons', function () {
    $manifest = json_decode((string) file_get_contents(spaPublic('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toHaveKeys(['name', 'short_name', 'start_url', 'scope', 'display', 'icons', 'theme_color'])
        ->and($manifest['start_url'])->toBe('/')
        ->and($manifest['scope'])->toBe('/')
        ->and($manifest['display'])->toBe('standalone')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and(collect($manifest['icons'])->pluck('purpose')->filter()->all())->toContain('maskable');

    foreach ($manifest['icons'] as $icon) {
        expect(public_path(ltrim($icon['src'], '/')))->toBeFile();
    }
});

it('has a service worker that never caches pages or data', function () {
    $worker = (string) file_get_contents(spaPublic('sw.js'));

    expect($worker)->toContain("'/offline.html'")
        ->and($worker)->toContain("request.mode === 'navigate'")
        ->and(spaPublic('offline.html'))->toBeFile();
});

it('links the manifest from the SPA shell', function () {
    expect((string) file_get_contents(base_path('frontend/index.html')))
        ->toContain('<link rel="manifest" href="/manifest.webmanifest" />')
        ->toContain('name="theme-color"');
});
