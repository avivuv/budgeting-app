<?php

use App\Http\Controllers\Telegram\WebhookController;
use App\Http\Controllers\Web\SpaController;
use App\Http\Middleware\VerifyTelegramSecret;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('telegram/webhook', WebhookController::class)
    ->middleware(VerifyTelegramSecret::class)->name('telegram.webhook');

/*
 * The backend is a REST API (/api/v1, routes/api.php); every page is the web
 * SPA (frontend/, docs/15). Only a few non-page routes live here: Fortify's
 * session endpoints (registered by the package), the passkey discovery file
 * and redirects for old links.
 */

// Password managers find where passkeys are managed (W3C passkey endpoints).
Route::get('.well-known/passkey-endpoints', fn () => response()->json([
    'enroll' => url('/settings/security'),
    'manage' => url('/settings/security'),
]))->name('well-known.passkeys');

// The SPA lived under /app during the migration (docs/18 §4): installed
// apps, bookmarks and emails sent then still use those links.
Route::get('app/{path?}', fn (Request $request, ?string $path = null) => redirect(
    '/'.$path.($request->getQueryString() ? '?'.$request->getQueryString() : ''),
    301,
))->where('path', '.*');

// Every other GET is a page of the SPA, so deep links and reloads work; the
// SPA router takes it from there (and does its own auth checks).
Route::get('/', SpaController::class)->name('home');
Route::fallback(SpaController::class)->name('spa');
