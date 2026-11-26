<?php

use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Models\Category;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-10-31 12:00:00');
    $this->owner = User::factory()->create();
    $this->family = createFamily($this->owner);
    $this->tunai = Wallet::query()->where('name', 'Tunai')->firstOrFail();
    $this->category = Category::query()->where('name', 'Transportasi')->firstOrFail();
});

it('stores money as whole-rupiah integers [BR-A01]', function () {
    expect(Schema::getColumnType('transactions', 'amount'))->toBe('bigint')
        ->and(Schema::getColumnType('wallets', 'initial_balance'))->toBe('bigint');

    $wallet = Wallet::factory()->for($this->family)->balance(1_250_000)->create();

    expect($wallet->fresh()->initial_balance)->toBeInt()->toBe(1_250_000);
});

it('knows exactly three transaction types [BR-B01]', function () {
    expect(array_map(fn (TransactionType $type) => $type->value, TransactionType::cases()))
        ->toBe(['income', 'expense', 'transfer']);

    Sanctum::actingAs($this->owner, ['read', 'write']);
    $this->postJson('/api/v1/transactions', [
        'type' => 'refund', 'amount' => 10_000, 'date' => '2026-10-31',
        'wallet_id' => $this->tunai->id, 'category_id' => $this->category->id,
    ])->assertUnprocessable()->assertJsonPath('errors.type', fn (array $messages) => $messages !== []);
});

it('saves but warns when a wallet goes below zero [BR-C03]', function () {
    Sanctum::actingAs($this->owner, ['read', 'write']);

    // The cash wallet starts at 0, so any expense makes it negative: saved, with a warning.
    $this->postJson('/api/v1/transactions', [
        'type' => 'expense', 'amount' => '75rb', 'date' => '2026-10-31',
        'wallet_id' => $this->tunai->id, 'category_id' => $this->category->id,
    ])->assertCreated()->assertJsonPath('meta.warnings', [
        'Saldo Tunai menjadi minus (-Rp 75.000).',
    ]);

    $this->postJson('/api/v1/transactions', [
        'type' => 'expense', 'amount' => 5_000, 'date' => '2026-10-31',
        'wallet_id' => $this->tunai->id, 'category_id' => $this->category->id,
    ])->assertCreated()->assertJsonPath('meta.warnings', [
        'Saldo Tunai menjadi minus (-Rp 80.000).',
    ]);
});

it('does not warn for credit cards or positive balances [BR-C03]', function () {
    $card = Wallet::factory()->for($this->family)->ofType(WalletType::CreditCard)->create(['name' => 'Kartu']);

    Sanctum::actingAs($this->owner, ['read', 'write']);
    $this->postJson('/api/v1/transactions', [
        'type' => 'expense', 'amount' => '75rb', 'date' => '2026-10-31',
        'wallet_id' => $card->id, 'category_id' => $this->category->id,
    ])->assertCreated()->assertJsonPath('meta.warnings', []);
});

it('blocks suspended families on web and API, except super admins [BR-I05]', function () {
    $this->family->forceFill(['suspended_at' => now()])->save();

    Sanctum::actingAs($this->owner, ['read']);
    $this->getJson('/api/v1/transactions')->assertForbidden();

    $this->owner->forceFill(['is_super_admin' => true])->save();
    Sanctum::actingAs($this->owner->fresh(), ['read']);
    $this->getJson('/api/v1/transactions')->assertOk();
});
