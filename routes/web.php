<?php

use App\Http\Controllers\Web\Family\SwitchFamilyController;
use App\Http\Controllers\Web\SpaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// No public landing page: guests end up on the login page, members on the dashboard.
Route::redirect('/', '/app/')->name('home');

// Web SPA (frontend/) during the migration; the SPA does its own auth checks.
Route::get('app/{path?}', SpaController::class)->where('path', '.*')->name('spa');

// Family pages moved to the SPA (M4, docs/18 §4). The family middleware sends
// people without a family to /onboarding, and invitation emails sent before the
// move link to /invitations/{token}: both forward to the SPA.
Route::get('onboarding', fn () => Inertia::location('/app/onboarding'))->name('onboarding.create');
Route::get('invitations/{token}', fn (string $token) => Inertia::location('/app/invitations/'.rawurlencode($token)))
    ->name('invitations.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::put('families/{family}/switch', SwitchFamilyController::class)->whereNumber('family')->name('families.switch');

    // Everything below runs inside the active family (tenant).
    Route::middleware('family')->group(function () {
        // The dashboard moved to the SPA home (M4, docs/18 §4). The old pages and
        // Fortify still send people to /dashboard: an Inertia visit gets a full
        // page load into the SPA, a plain request a redirect.
        Route::get('dashboard', fn () => Inertia::location('/app/'))->name('dashboard');

        // Transactions moved to the SPA (M4, docs/18 §4): /api/v1/transactions only.

        // Notifications moved to the SPA (M4, docs/18 §4): /api/v1/notifications only.

        // Reports moved to the SPA (M4, docs/18 §4): /api/v1/reports/* only.
        // Bookmarks and the old pages' menu forward with the same filter.
        Route::get('reports', fn (Request $request) => Inertia::location('/app/reports'.($request->getQueryString() ? '?'.$request->getQueryString() : '')))
            ->name('reports.index');

        // Budgets moved to the SPA (M4, docs/18 §4): /api/v1/budgets only.
        // Alerts link to /budgets, which forwards to the SPA until it moves to / (M5).
        Route::get('budgets', fn (Request $request) => Inertia::location('/app/budgets'.($request->getQueryString() ? '?'.$request->getQueryString() : '')))
            ->name('budgets.index');

        // Wallets, categories, savings and members moved to the SPA (M4, docs/18 §4): /api/v1 only.
    });
});

require __DIR__.'/settings.php';
