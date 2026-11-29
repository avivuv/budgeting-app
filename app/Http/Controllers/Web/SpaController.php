<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the web SPA (frontend/) for every page path, so deep links and
 * reloads work; the SPA router takes it from there. The build lives in
 * public/spa (hashed assets under /spa/assets are plain files); the PWA
 * files are answered at the root so the service worker's scope covers
 * every page. Unknown API paths stay a JSON 404.
 */
class SpaController extends Controller
{
    /** @var array<string, string> PWA files at the root => content type */
    private const array FILES = [
        'sw.js' => 'text/javascript; charset=UTF-8',
        'manifest.webmanifest' => 'application/manifest+json',
        'offline.html' => 'text/html; charset=UTF-8',
    ];

    public function __invoke(Request $request): BinaryFileResponse
    {
        abort_if($request->is('api/*', 'sanctum/*', 'spa/*'), 404);

        $path = $request->path();
        $name = array_key_exists($path, self::FILES) ? $path : 'index.html';
        $file = public_path('spa/'.$name);

        abort_unless(is_file($file), 404, 'Aplikasi web belum di-build. Jalankan: pnpm --dir frontend build');

        return response()->file($file, [
            'Content-Type' => self::FILES[$name] ?? 'text/html; charset=UTF-8',
            // The shell names the hashed assets of the latest build: always fetch it fresh.
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
