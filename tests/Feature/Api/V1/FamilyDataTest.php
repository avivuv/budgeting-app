<?php

use App\Enums\FamilyRole;
use App\Enums\ReceiptStatus;
use App\Models\Activity;
use App\Models\Family;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\GoldenFamily;

/*
| Scenarios: docs/test-cases/family-data.md · Contract: docs/api-contracts/family-data.md
*/

beforeEach(function () {
    $this->golden = GoldenFamily::seed();
});

describe('positive', function () {
    it('[FDT-01] allows owner to export all family data as a ZIP archive [BR-I08][BR-B14]', function () {
        Storage::fake((string) config('filesystems.uploads', 'local'));
        $disk = Storage::disk((string) config('filesystems.uploads', 'local'));
        $disk->put('receipts/sample.jpg', 'fake-image-bytes');

        $receipt = Receipt::factory()->create([
            'family_id' => $this->golden->family->id,
            'user_id' => $this->golden->ayah->id,
            'file_path' => 'receipts/sample.jpg',
            'status' => ReceiptStatus::Confirmed,
            'merchant' => 'Indomaret',
            'total' => 50_000,
        ]);

        Sanctum::actingAs($this->golden->ayah, ['read']);

        $response = $this->get('/api/v1/family/export');
        $response->assertOk();
        expect((string) $response->headers->get('content-type'))->toContain('application/zip');

        $tmpZip = tempnam(sys_get_temp_dir(), 'test-zip-');
        file_put_contents($tmpZip, $response->getFile()->getContent());

        $zip = new ZipArchive;
        expect($zip->open($tmpZip))->toBeTrue();
        expect($zip->locateName('family.json'))->not->toBeFalse();
        expect($zip->locateName('transactions.csv'))->not->toBeFalse();
        expect($zip->locateName("receipts/{$receipt->id}-sample.jpg"))->not->toBeFalse();

        $json = json_decode((string) $zip->getFromName('family.json'), true);
        expect($json['family']['id'])->toBe($this->golden->family->id)
            ->and($json['transactions'])->not->toBeEmpty()
            ->and($json['receipts'])->toHaveCount(1);

        $csv = (string) $zip->getFromName('transactions.csv');
        expect($csv)->toContain('Tanggal,Jenis,Kategori');

        $zip->close();
        @unlink($tmpZip);

        $this->assertDatabaseHas('activity_log', [
            'family_id' => $this->golden->family->id,
            'event' => 'exported',
            'causer_id' => $this->golden->ayah->id,
        ], 'activity');
    });

    it('[FDT-02] allows owner to soft-delete a family and updates active family for members [BR-I08][BR-B14]', function () {
        $otherFamily = Family::factory()->create(['name' => 'Keluarga Kedua']);
        $otherFamily->members()->attach($this->golden->ayah->id, [
            'role' => FamilyRole::Owner->value,
            'joined_at' => now(),
        ]);
        $this->golden->ayah->forceFill(['current_family_id' => $this->golden->family->id])->save();
        $this->golden->ibu->forceFill(['current_family_id' => $this->golden->family->id])->save();

        Sanctum::actingAs($this->golden->ayah, ['read', 'write']);

        $response = $this->deleteJson("/api/v1/families/{$this->golden->family->id}", [
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.current_family_id', $otherFamily->id);

        $this->assertSoftDeleted('families', ['id' => $this->golden->family->id]);
        expect($this->golden->ayah->fresh()->current_family_id)->toBe($otherFamily->id);
        expect($this->golden->ibu->fresh()->current_family_id)->toBeNull();

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonCount(1, 'data.families')
            ->assertJsonPath('data.families.0.id', $otherFamily->id);

        expect(Activity::query()
            ->where('family_id', $this->golden->family->id)
            ->where('event', 'deleted')
            ->exists())->toBeTrue();
    });
});

describe('negative', function () {
    it('[FDT-21] blocks admin, member, and viewer from exporting family data [BR-I08]', function () {
        $admin = User::factory()->create();
        addMember($this->golden->family, FamilyRole::Admin, $admin);

        $viewer = User::factory()->create();
        addMember($this->golden->family, FamilyRole::Viewer, $viewer);

        foreach ([$admin, $this->golden->ibu, $viewer] as $user) {
            Sanctum::actingAs($user, ['read']);
            $this->getJson('/api/v1/family/export')->assertForbidden();
        }
    });

    it('[FDT-22] blocks admin, member, and viewer from deleting a family [BR-I08]', function () {
        $admin = User::factory()->create();
        addMember($this->golden->family, FamilyRole::Admin, $admin);

        $viewer = User::factory()->create();
        addMember($this->golden->family, FamilyRole::Viewer, $viewer);

        foreach ([$admin, $this->golden->ibu, $viewer] as $user) {
            Sanctum::actingAs($user, ['read', 'write']);
            $this->deleteJson("/api/v1/families/{$this->golden->family->id}", [
                'password' => 'password',
            ])->assertForbidden();
        }

        $this->assertNotSoftDeleted('families', ['id' => $this->golden->family->id]);
    });

    it('[FDT-23] rejects family deletion when password is wrong', function () {
        Sanctum::actingAs($this->golden->ayah, ['read', 'write']);

        $this->deleteJson("/api/v1/families/{$this->golden->family->id}", [
            'password' => 'salah-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertNotSoftDeleted('families', ['id' => $this->golden->family->id]);
    });

    it('[FDT-24] enforces token abilities on export and delete family', function () {
        Sanctum::actingAs($this->golden->ayah, ['write']);
        $this->getJson('/api/v1/family/export')->assertForbidden();

        Sanctum::actingAs($this->golden->ayah, ['read']);
        $this->deleteJson("/api/v1/families/{$this->golden->family->id}", [
            'password' => 'password',
        ])->assertForbidden();
    });

    it('[FDT-25] returns 404 when deleting a family the user does not belong to [BR-I06]', function () {
        $other = Family::factory()->create();
        Sanctum::actingAs($this->golden->ayah, ['read', 'write']);

        $this->deleteJson("/api/v1/families/{$other->id}", [
            'password' => 'password',
        ])->assertNotFound();

        $this->assertNotSoftDeleted('families', ['id' => $other->id]);
    });
});
