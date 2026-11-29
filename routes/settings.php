<?php

use App\Http\Controllers\Settings\AppearanceController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Profile, security and API tokens moved to the SPA (M4, docs/18 §4):
// /api/v1/me/* only. Old links and bookmarks forward to the SPA page.
Route::get('settings/{page?}', fn (?string $page = null) => Inertia::location('/app/settings/'.match ($page) {
    'security', 'api-tokens' => $page,
    default => 'profile',
}))->where('page', '.*')->name('settings');

Route::middleware(['auth'])->group(function () {
    // The theme toggle in the header of the pages still on Inertia (reports).
    Route::patch('settings/appearance', [AppearanceController::class, 'update'])->name('appearance.update');
});

Route::get('.well-known/passkey-endpoints', fn () => response()->json([
    'enroll' => url('/app/settings/security'),
    'manage' => url('/app/settings/security'),
]))->name('well-known.passkeys');
