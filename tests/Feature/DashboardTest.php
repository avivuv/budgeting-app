<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;

/*
| The dashboard lives in the SPA home since M4 (docs/18 §4). /dashboard stays
| as the landing route of the old pages and Fortify; its widgets are covered
| over the API (REP-01…REP-14, tests/Feature/Api/V1/ReportTest.php).
*/

it('redirects guests to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('sends users without a family to onboarding', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('onboarding.create'));
});

it('opens the SPA home for family members', function () {
    $user = User::factory()->create();
    createFamily($user);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect('/app/');
});

it('answers an Inertia visit with a full page load into the SPA', function () {
    $user = User::factory()->create();
    createFamily($user);

    $this->actingAs($user)
        ->get(route('dashboard'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        ])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/app/');
});
