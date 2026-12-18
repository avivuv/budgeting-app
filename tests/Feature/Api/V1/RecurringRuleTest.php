<?php

use App\Enums\FamilyRole;
use App\Enums\RecurringFrequency;
use App\Enums\TransactionSource;
use App\Enums\TransactionType;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Family;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Tenancy\TenantContext;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\GoldenFamily;

/*
| Scenarios: docs/test-cases/recurring.md · Contract: docs/api-contracts/recurring.md
|
| Golden family (Tunai 1.200.000, BCA 15.100.000); today 31 Oct 2026.
*/

beforeEach(function () {
    $this->travelTo('2026-10-31 12:00:00');
    $this->golden = GoldenFamily::seed();
});

function recurringAs(User $user, array $abilities = ['read', 'write']): void
{
    Sanctum::actingAs($user, $abilities);
}

describe('positive', function () {
    it('[REC-01] creates a monthly recurring expense with typed amount and logs activity [BR-A03] [BR-B14]', function () {
        // GIVEN Ayah (owner)
        recurringAs($this->golden->ayah);

        // WHEN he creates a monthly recurring rule for "500rb" on the 31st
        $response = $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => '500rb',
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'note' => 'Tagihan Internet',
            'frequency' => 'monthly',
            'interval' => 1,
            'day_of_month' => 31,
            'next_run_at' => '2026-11-30',
            'auto_create' => true,
            'remind_days_before' => 2,
        ]);

        // THEN 201, stored in DB, readable in GET /recurring, and logged
        $response->assertCreated()
            ->assertJsonPath('data.amount', 500_000)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.day_of_month', 31);

        $ruleId = $response->json('data.id');
        $this->assertDatabaseHas('recurring_rules', [
            'id' => $ruleId,
            'amount' => 500_000,
            'note' => 'Tagihan Internet',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/recurring')
            ->assertOk()
            ->assertJsonPath('data.0.id', $ruleId)
            ->assertJsonPath('meta.can_create', true);

        expect(Activity::query()->where('subject_type', RecurringRule::class)->where('subject_id', $ruleId)->exists())->toBeTrue();
    });

    it('[REC-02] allows member to create a bill reminder and lets owner manage it [BR-B09] [BR-G03]', function () {
        // GIVEN Ibu (member)
        recurringAs($this->golden->ibu);

        // WHEN she creates a manual reminder (auto_create: false)
        $response = $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 350_000,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'note' => 'Listrik',
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-05',
            'auto_create' => false,
            'remind_days_before' => 3,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.auto_create', false)
            ->assertJsonPath('data.can_edit', true);

        // THEN Ayah (owner) also sees can_edit = true
        recurringAs($this->golden->ayah);
        $this->getJson('/api/v1/recurring')
            ->assertOk()
            ->assertJsonPath('data.0.can_edit', true);
    });

    it('[REC-03] updates amount and note of a recurring rule [BR-B14]', function () {
        recurringAs($this->golden->ayah);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'created_by' => $this->golden->ayah->id,
        ]);

        $response = $this->putJson("/api/v1/recurring/{$rule->id}", [
            'type' => 'expense',
            'amount' => '750rb',
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'note' => 'Internet + TV',
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.amount', 750_000)
            ->assertJsonPath('data.note', 'Internet + TV');
    });

    it('[REC-04] pauses and resumes a recurring rule', function () {
        recurringAs($this->golden->ayah);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'created_by' => $this->golden->ayah->id,
            'is_active' => true,
        ]);

        $this->patchJson("/api/v1/recurring/{$rule->id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->patchJson("/api/v1/recurring/{$rule->id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    });

    it('[REC-05] records a recurring transaction when user confirms "Sudah dibayar" [BR-G03]', function () {
        recurringAs($this->golden->ibu);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'type' => TransactionType::Expense,
            'amount' => 200_000,
            'wallet_id' => $this->golden->wallets['Tunai']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'note' => 'Air PDAM',
            'frequency' => RecurringFrequency::Monthly,
            'interval' => 1,
            'day_of_month' => 31,
            'next_run_at' => '2026-10-31',
            'auto_create' => false,
            'created_by' => $this->golden->ibu->id,
        ]);

        $response = $this->postJson("/api/v1/recurring/{$rule->id}/pay");

        $response->assertOk()
            ->assertJsonPath('data.rule.next_run_at', '2026-11-30');

        $this->assertDatabaseHas('transactions', [
            'id' => $response->json('data.transaction_id'),
            'recurring_rule_id' => $rule->id,
            'source' => TransactionSource::Recurring->value,
            'amount' => 200_000,
            'date' => '2026-10-31',
        ]);
    });

    it('[REC-06] deduplicates repeated "Sudah dibayar" requests with the same Idempotency-Key [BR-B13]', function () {
        recurringAs($this->golden->ayah);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $this->golden->wallets['Tunai']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'day_of_month' => 31,
            'next_run_at' => '2026-10-31',
            'auto_create' => false,
            'created_by' => $this->golden->ayah->id,
        ]);

        $headers = ['Idempotency-Key' => 'rec-pay-001'];
        $this->postJson("/api/v1/recurring/{$rule->id}/pay", [], $headers)->assertOk();
        $this->postJson("/api/v1/recurring/{$rule->id}/pay", [], $headers)->assertOk();

        expect(Transaction::query()->where('recurring_rule_id', $rule->id)->count())->toBe(1)
            ->and($rule->fresh()->next_run_at->toDateString())->toBe('2026-11-30');
    });

    it('[REC-07] deletes a recurring rule while keeping past transactions intact', function () {
        recurringAs($this->golden->ayah);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $this->golden->wallets['Tunai']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'next_run_at' => '2026-10-31',
            'created_by' => $this->golden->ayah->id,
        ]);

        $pay = $this->postJson("/api/v1/recurring/{$rule->id}/pay")->assertOk();
        $txId = $pay->json('data.transaction_id');

        $this->deleteJson("/api/v1/recurring/{$rule->id}")->assertNoContent();

        $this->assertDatabaseMissing('recurring_rules', ['id' => $rule->id]);
        $this->assertDatabaseHas('transactions', ['id' => $txId, 'recurring_rule_id' => null]);
    });
});

describe('negative', function () {
    it('[REC-21] rejects invalid amount, end_at before next_run_at, and category type mismatch', function () {
        recurringAs($this->golden->ayah);

        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 0,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Gaji']->id, // income category for expense
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-10',
            'end_at' => '2026-11-01',
        ])->assertUnprocessable()->assertJsonValidationErrors(['amount', 'end_at']);

        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 100_000,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Gaji']->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-10',
        ])->assertUnprocessable()->assertJsonPath('rule', 'BR-B02');

        expect(RecurringRule::query()->count())->toBe(0);
    });

    it('[REC-22] rejects creating a rule with an archived wallet or category [BR-G04]', function () {
        recurringAs($this->golden->ayah);
        $archivedWallet = Wallet::factory()->archived()->create(['family_id' => $this->golden->family->id]);

        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 100_000,
            'wallet_id' => $archivedWallet->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ])->assertUnprocessable()->assertJsonPath('rule', 'BR-G04');

        $archivedCat = Category::factory()->expense()->create([
            'family_id' => $this->golden->family->id,
            'is_archived' => true,
        ]);

        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 100_000,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $archivedCat->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ])->assertUnprocessable()->assertJsonPath('rule', 'BR-G04');
    });

    it('[REC-23] rejects resuming a rule whose wallet or category was archived [BR-G04]', function () {
        recurringAs($this->golden->ayah);
        $wallet = Wallet::factory()->archived()->create(['family_id' => $this->golden->family->id]);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $wallet->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'is_active' => false,
            'created_by' => $this->golden->ayah->id,
        ]);

        $this->patchJson("/api/v1/recurring/{$rule->id}/toggle")
            ->assertUnprocessable()
            ->assertJsonPath('rule', 'BR-G04');
    });

    it('[REC-24] rejects marking a paused rule as paid', function () {
        recurringAs($this->golden->ayah);
        $rule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'is_active' => false,
            'created_by' => $this->golden->ayah->id,
        ]);

        $this->postJson("/api/v1/recurring/{$rule->id}/pay")
            ->assertUnprocessable()
            ->assertJsonPath('rule', 'BR-G04');
    });

    it('[REC-25] blocks viewer writes and member edits to another member rule [BR-B09]', function () {
        $ayahRule = RecurringRule::factory()->create([
            'family_id' => $this->golden->family->id,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'created_by' => $this->golden->ayah->id,
        ]);

        $viewer = User::factory()->create();
        addMember($this->golden->family, FamilyRole::Viewer, $viewer);
        recurringAs($viewer); // viewer
        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 50_000,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ])->assertForbidden();

        recurringAs($this->golden->ibu); // member editing Ayah's rule
        $this->putJson("/api/v1/recurring/{$ayahRule->id}", [
            'type' => 'expense',
            'amount' => 99_000,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ])->assertForbidden();

        $this->deleteJson("/api/v1/recurring/{$ayahRule->id}")->assertForbidden();
    });

    it('[REC-26] blocks read-only token from writing', function () {
        recurringAs($this->golden->ayah, ['read']);

        $this->getJson('/api/v1/recurring')->assertOk();
        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 50_000,
            'wallet_id' => $this->golden->wallets['BCA']->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ])->assertForbidden();
    });

    it('[REC-27] returns 404 when accessing or referencing another family data [BR-I06]', function () {
        $otherUser = User::factory()->create();
        $otherFamily = createFamily($otherUser, 'Keluarga Lain');
        $otherWallet = Wallet::factory()->create(['family_id' => $otherFamily->id]);
        $otherCategory = Category::factory()->expense()->create(['family_id' => $otherFamily->id]);
        $otherRule = app(TenantContext::class)->run($otherFamily, fn () => RecurringRule::factory()->create([
            'family_id' => $otherFamily->id,
            'wallet_id' => $otherWallet->id,
            'category_id' => $otherCategory->id,
            'created_by' => $otherUser->id,
        ]));

        recurringAs($this->golden->ayah);

        $this->postJson('/api/v1/recurring', [
            'type' => 'expense',
            'amount' => 50_000,
            'wallet_id' => $otherWallet->id,
            'category_id' => $this->golden->categories['Makanan']->id,
            'frequency' => 'monthly',
            'next_run_at' => '2026-11-01',
        ])->assertNotFound();

        $this->patchJson("/api/v1/recurring/{$otherRule->id}/toggle")->assertNotFound();
        $this->deleteJson("/api/v1/recurring/{$otherRule->id}")->assertNotFound();
    });
});
