<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// The old Inertia family switcher (until M5 removes Inertia).
it('switches only to families the user belongs to [BR-I06]', function () {
    $user = User::factory()->create();
    $first = createFamily($user, 'Pertama');
    $second = createFamily($user, 'Kedua');
    $foreign = createFamily(name: 'Tetangga');

    $this->actingAs($user)->put(route('families.switch', $first->id))->assertRedirect(route('dashboard'));
    expect($user->fresh()->current_family_id)->toBe($first->id);

    $this->actingAs($user)->put(route('families.switch', $foreign->id))->assertNotFound();
    expect($user->fresh()->current_family_id)->toBe($first->id);

    // The family switcher of the old pages reads the shared props.
    $this->actingAs($user)
        ->get(route('reports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('family.name', 'Pertama')
            ->where('family.role', 'owner')
            ->where('family.can.manage', true)
            ->count('families', 2));

    expect($second->id)->not->toBe($first->id);
});
