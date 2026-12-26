<?php

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\UsageLog;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_super_admin' => true]);
    $this->family = Family::factory()->create(['name' => 'Keluarga Satu', 'slug' => 'keluarga-satu']);
});

it('[ADM-01] lists and filters families across tenants without requiring membership', function () {
    Family::factory()->create(['name' => 'Ditangguhkan', 'suspended_at' => now()]);
    Family::factory()->create(['name' => 'Dihapus', 'deleted_at' => now()]);
    $this->family->members()->attach(User::factory()->create()->id, ['role' => 'owner']);
    Sanctum::actingAs($this->admin, ['read', 'write']);

    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.is_super_admin', true);
    $this->withHeader('X-Family-Id', '999999')->getJson('/api/v1/admin/families')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/admin/families?search=keluarga-satu')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->family->id)->assertJsonPath('data.0.members_count', 1);
    $this->getJson('/api/v1/admin/families?status=suspended')->assertOk()->assertJsonPath('data.0.name', 'Ditangguhkan');
    Family::factory()->count(21)->create();
    $this->getJson('/api/v1/admin/families?status=active')->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 22);
    $this->getJson('/api/v1/admin/families?status=active&page=2')->assertJsonCount(2, 'data');
});

it('[ADM-02] updates quota without resetting usage or accepting unrelated fields [BR-H05][BR-B14]', function () {
    UsageLog::query()->forceCreate(['family_id' => $this->family->id, 'feature' => UsageLog::RECEIPT_SCAN, 'period' => now()->startOfMonth(), 'count' => 12]);
    Sanctum::actingAs($this->admin, ['read', 'write']);

    foreach ([0, 100] as $quota) {
        $this->patchJson('/api/v1/admin/families/'.$this->family->id, [
            'receipt_quota_monthly' => $quota, 'name' => 'Diubah', 'is_super_admin' => true,
        ])->assertOk()->assertJsonPath('data.receipt_quota_monthly', $quota)->assertJsonPath('data.name', 'Keluarga Satu');
        $this->getJson('/api/v1/admin/families')->assertJsonPath('data.0.receipt_quota_monthly', $quota);
    }
    $this->assertDatabaseHas('usage_logs', ['family_id' => $this->family->id, 'count' => 12]);
    $this->assertDatabaseHas('activity_log', ['family_id' => $this->family->id, 'event' => 'admin_updated', 'causer_id' => $this->admin->id], 'activity');
});

it('[ADM-03] suspends idempotently and restores member access [BR-I05]', function () {
    $owner = User::factory()->create();
    $family = createFamily($owner);
    Sanctum::actingAs($this->admin, ['read', 'write']);
    $url = '/api/v1/admin/families/'.$family->id;
    $first = $this->patchJson($url, ['suspended' => true])->assertOk()->json('data.suspended_at');
    $this->travel(1)->minutes();
    $this->patchJson($url, ['suspended' => true])->assertOk()->assertJsonPath('data.suspended_at', $first);
    $this->getJson('/api/v1/admin/families')->assertOk();

    Sanctum::actingAs($owner, ['read', 'write']);
    $this->getJson('/api/v1/wallets')->assertForbidden();
    $this->postJson('/api/v1/wallets', ['name' => 'Tidak boleh', 'type' => 'cash'])->assertForbidden();
    $this->assertDatabaseMissing('wallets', ['name' => 'Tidak boleh']);

    Sanctum::actingAs($this->admin, ['read', 'write']);
    $this->patchJson($url, ['suspended' => false])->assertOk()->assertJsonPath('data.suspended_at', null);
    Sanctum::actingAs($owner, ['read', 'write']);
    $this->getJson('/api/v1/wallets')->assertOk();
});

it('[ADM-04] rejects guests and every ordinary family role without mutation', function () {
    $url = '/api/v1/admin/families/'.$this->family->id;
    $this->getJson('/api/v1/admin/families')->assertUnauthorized();
    $this->patchJson($url, ['suspended' => true])->assertUnauthorized();
    foreach (FamilyRole::cases() as $role) {
        $user = User::factory()->create();
        $this->family->members()->attach($user->id, ['role' => $role->value]);
        Sanctum::actingAs($user, ['read', 'write']);
        $this->getJson('/api/v1/admin/families')->assertForbidden();
        $this->patchJson($url, ['suspended' => true])->assertForbidden();
    }
    expect($this->family->fresh()->suspended_at)->toBeNull();
});

it('[ADM-05] rejects invalid updates and filters without changing data', function () {
    Sanctum::actingAs($this->admin, ['read', 'write']);
    foreach ([[], ['receipt_quota_monthly' => -1], ['receipt_quota_monthly' => 1.5], ['receipt_quota_monthly' => 1000001], ['suspended' => 'maybe'], ['suspended' => null]] as $payload) {
        $this->patchJson('/api/v1/admin/families/'.$this->family->id, $payload)->assertUnprocessable();
    }
    foreach (['status=deleted', 'page=0', 'search='.str_repeat('x', 101)] as $query) {
        $this->getJson('/api/v1/admin/families?'.$query)->assertUnprocessable();
    }
    expect($this->family->fresh()->receipt_quota_monthly)->toBe(50)->and($this->family->fresh()->suspended_at)->toBeNull();
});

it('[ADM-06] treats deleted and missing families as not found', function () {
    $this->family->delete();
    Sanctum::actingAs($this->admin, ['read', 'write']);
    foreach ([$this->family->id, 999999] as $id) {
        $this->patchJson('/api/v1/admin/families/'.$id, ['suspended' => true])->assertNotFound();
    }
    expect($this->family->fresh()->suspended_at)->toBeNull();
});

it('[ADM-07] requires the matching token ability for global administrators', function () {
    Sanctum::actingAs($this->admin, ['read']);
    $this->getJson('/api/v1/admin/families')->assertOk();
    $this->patchJson('/api/v1/admin/families/'.$this->family->id, ['suspended' => true])->assertForbidden();
    Sanctum::actingAs($this->admin, ['write']);
    $this->getJson('/api/v1/admin/families')->assertForbidden();
    $this->patchJson('/api/v1/admin/families/'.$this->family->id, ['suspended' => true])->assertOk();
});
