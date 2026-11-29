<?php

use App\Models\User;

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

    expect($second->id)->not->toBe($first->id);
});
