<?php

use App\Http\Controllers\Web\Family\InvitationController;
use App\Http\Controllers\Web\Family\MemberController;
use App\Http\Controllers\Web\Family\OnboardingController;
use App\Http\Controllers\Web\Family\SwitchFamilyController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\Receipt\ReceiptController;
use App\Http\Controllers\Web\Report\ReportController;
use App\Http\Controllers\Web\Savings\SavingGoalController;
use App\Http\Controllers\Web\SpaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// No public landing page: guests end up on the login page, members on the dashboard.
Route::redirect('/', '/app/')->name('home');

// Web SPA (frontend/) during the migration; the SPA does its own auth checks.
Route::get('app/{path?}', SpaController::class)->where('path', '.*')->name('spa');

Route::middleware(['auth', 'verified'])->group(function () {
    // Before a family exists.
    Route::get('onboarding', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::put('families/{family}/switch', SwitchFamilyController::class)->whereNumber('family')->name('families.switch');

    // The invitee is not a member yet: resolved by token, no family context (BR-I07).
    Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');

    // Everything below runs inside the active family (tenant).
    Route::middleware('family')->group(function () {
        // The dashboard moved to the SPA home (M4, docs/18 §4). The old pages and
        // Fortify still send people to /dashboard: an Inertia visit gets a full
        // page load into the SPA, a plain request a redirect.
        Route::get('dashboard', fn () => Inertia::location('/app/'))->name('dashboard');

        // Transactions moved to the SPA (M4, docs/18 §4): /api/v1/transactions only.

        Route::get('receipts', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::post('receipts', [ReceiptController::class, 'store'])->name('receipts.store');
        Route::get('receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
        Route::get('receipts/{receipt}/image', [ReceiptController::class, 'image'])->name('receipts.image');
        Route::put('receipts/{receipt}', [ReceiptController::class, 'update'])->name('receipts.update');
        Route::post('receipts/{receipt}/confirm', [ReceiptController::class, 'confirm'])->name('receipts.confirm');
        Route::delete('receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

        // Budgets moved to the SPA (M4, docs/18 §4): /api/v1/budgets only.
        // Alerts link to /budgets, which forwards to the SPA until it moves to / (M5).
        Route::get('budgets', fn (Request $request) => Inertia::location('/app/budgets'.($request->getQueryString() ? '?'.$request->getQueryString() : '')))
            ->name('budgets.index');

        Route::get('savings', [SavingGoalController::class, 'index'])->name('savings.index');
        Route::post('savings', [SavingGoalController::class, 'store'])->name('savings.store');
        Route::put('savings/{goal}', [SavingGoalController::class, 'update'])->name('savings.update');
        Route::post('savings/{goal}/contribute', [SavingGoalController::class, 'contribute'])->name('savings.contribute');
        Route::delete('savings/{goal}', [SavingGoalController::class, 'destroy'])->name('savings.destroy');

        // Wallets and categories moved to the SPA (M4, docs/18 §4): /api/v1 only.

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::post('members/invitations', [MemberController::class, 'invite'])->name('members.invite');
        Route::delete('members/invitations/{invitation}', [MemberController::class, 'revokeInvitation'])->name('members.invitations.destroy');
        Route::patch('members/{member}', [MemberController::class, 'updateRole'])->whereNumber('member')->name('members.update');
        Route::delete('members/{member}', [MemberController::class, 'remove'])->whereNumber('member')->name('members.destroy');
        Route::post('family/leave', [MemberController::class, 'leave'])->name('family.leave');
    });
});

require __DIR__.'/settings.php';
