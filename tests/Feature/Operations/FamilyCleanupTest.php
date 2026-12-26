<?php

use App\Enums\ReceiptStatus;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Family;
use App\Models\Invitation;
use App\Models\Receipt;
use App\Models\RecurringRule;
use App\Models\SavingGoal;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\UsageLog;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Services\Family\FamilyCleanupService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Fixtures\GoldenFamily;

beforeEach(function () {
    config(['filesystems.uploads' => 'local']);
    Storage::fake('local');
});

it('[CLN-01][CLN-03] purges expired families and their dependant data and files while keeping users [BR-I08]', function () {
    $golden = GoldenFamily::seed();
    $family = $golden->family;
    $otherFamily = Family::factory()->create();
    $notification = $golden->ayah->notifications()->create([
        'id' => Str::uuid()->toString(), 'type' => 'family-test', 'data' => ['family_id' => $family->id],
    ]);
    $otherNotification = $golden->ayah->notifications()->create([
        'id' => Str::uuid()->toString(), 'type' => 'family-test', 'data' => ['family_id' => $otherFamily->id],
    ]);
    Budget::factory()->forCategory($golden->categories['Makanan'], now()->startOfMonth()->toDateString(), 500000)->create();
    SavingGoal::factory()->create(['family_id' => $family->id, 'wallet_id' => $golden->wallets['BCA']->id]);
    UsageLog::query()->create(['feature' => 'receipt_scan', 'period' => now()->startOfMonth(), 'count' => 3]);
    $tag = Tag::query()->create(['name' => 'Cleanup']);
    Transaction::query()->firstOrFail()->tags()->attach($tag->id);
    Invitation::query()->create(['email' => 'cleanup@example.test', 'role' => 'member', 'token' => 'cleanup-token', 'expires_at' => now()->addDays(7)]);
    Category::factory()->childOf($golden->categories['Makanan'])->create();
    RecurringRule::factory()->create([
        'family_id' => $family->id, 'wallet_id' => $golden->wallets['BCA']->id,
        'category_id' => $golden->categories['Makanan']->id, 'created_by' => $golden->ayah->id,
    ]);
    $receipt = Receipt::factory()->create(['family_id' => $family->id, 'file_path' => 'receipts/old.jpg']);
    $receipt->items()->create(['name' => 'Susu', 'qty' => 1, 'total' => 15000]);
    Storage::disk('local')->put('receipts/old.jpg', 'old');
    app(ActivityRepositoryInterface::class)->record($family->id, $family, $golden->ayah, 'deleted', 'Dihapus');
    $family->forceFill(['deleted_at' => now()->subDays(30)])->save();

    $this->artisan('families:purge')->assertSuccessful();
    $this->artisan('families:purge')->assertSuccessful();

    $this->assertDatabaseMissing('families', ['id' => $family->id]);
    foreach (['wallets', 'categories', 'transactions', 'recurring_rules', 'receipts', 'family_user', 'usage_logs', 'budgets', 'saving_goals', 'tags', 'invitations'] as $table) {
        $this->assertDatabaseMissing($table, ['family_id' => $family->id]);
    }
    $this->assertDatabaseMissing('receipt_items', ['receipt_id' => $receipt->id]);
    $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    $this->assertDatabaseHas('notifications', ['id' => $otherNotification->id]);
    $this->assertDatabaseMissing('activity_log', ['family_id' => $family->id], 'activity');
    $this->assertDatabaseHas('users', ['id' => $golden->ayah->id, 'current_family_id' => null]);
    Storage::disk('local')->assertMissing('receipts/old.jpg');
    $this->assertDatabaseHas('families', ['id' => $otherFamily->id]);
});

it('[CLN-02] preserves active suspended and recently deleted families [BR-I08]', function () {
    $families = [
        Family::factory()->create(), Family::factory()->create(['suspended_at' => now()->subDays(60)]),
        Family::factory()->create(['deleted_at' => now()->subDays(30)->addSecond()]),
    ];
    $this->artisan('families:purge')->assertSuccessful();
    foreach ($families as $family) {
        $this->assertDatabaseHas('families', ['id' => $family->id]);
    }
});

it('[CLN-03] tolerates already missing files during permanent deletion [BR-I08]', function () {
    $family = Family::factory()->create(['deleted_at' => now()->subDays(31)]);
    Receipt::factory()->create(['family_id' => $family->id, 'file_path' => 'receipts/missing.jpg']);
    expect(app(FamilyCleanupService::class)->purgeExpired())->toBe(1);
    $this->assertDatabaseMissing('families', ['id' => $family->id]);
});

it('[CLN-04] retains metadata for retry when storage refuses deletion [BR-I08]', function () {
    $family = Family::factory()->create(['deleted_at' => now()->subDays(31)]);
    $receipt = Receipt::factory()->create(['family_id' => $family->id, 'file_path' => 'receipts/fail.jpg']);
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('exists')->with('receipts/fail.jpg')->andReturnTrue();
    $disk->shouldReceive('delete')->with('receipts/fail.jpg')->andReturnFalse();
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);
    expect(fn () => app(FamilyCleanupService::class)->purgeExpired())->toThrow(RuntimeException::class);
    $this->assertDatabaseHas('families', ['id' => $family->id]);
    $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'file_path' => 'receipts/fail.jpg']);
});

it('[CLN-05] cleans stale receipts for suspended and deleted families but retains confirmed files [BR-H10]', function () {
    foreach ([['suspended_at' => now()], ['deleted_at' => now()]] as $state) {
        $family = Family::factory()->create($state);
        $draft = Receipt::factory()->parsed()->create(['family_id' => $family->id, 'expires_at' => now()->subHour()]);
        $stale = Receipt::factory()->create(['family_id' => $family->id, 'status' => ReceiptStatus::Rejected, 'file_path' => 'receipts/'.$family->id.'.jpg', 'updated_at' => now()->subDays(8)]);
        $confirmed = Receipt::factory()->create(['family_id' => $family->id, 'status' => ReceiptStatus::Confirmed, 'file_path' => 'receipts/keep-'.$family->id.'.jpg', 'updated_at' => now()->subDays(8)]);
        Storage::disk('local')->put($stale->file_path, 'stale');
        Storage::disk('local')->put($confirmed->file_path, 'keep');
        $this->artisan('receipts:expire')->assertSuccessful();
        expect($draft->fresh()->status)->toBe(ReceiptStatus::Expired)->and($stale->fresh()->file_path)->toBeNull();
        Storage::disk('local')->assertMissing($stale->file_path);
        Storage::disk('local')->assertExists($confirmed->file_path);
    }
});
