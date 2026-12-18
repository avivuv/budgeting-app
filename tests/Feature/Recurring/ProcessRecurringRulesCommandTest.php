<?php

use App\Enums\RecurringFrequency;
use App\Enums\TransactionSource;
use App\Enums\TransactionType;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Notifications\RecurringPausedNotification;
use App\Notifications\RecurringReminderNotification;
use Illuminate\Support\Facades\Notification;
use Tests\Fixtures\GoldenFamily;

/*
| Scheduler scenarios: docs/test-cases/recurring.md (REC-08..12)
*/

beforeEach(function () {
    Notification::fake();
    $this->golden = GoldenFamily::seed();
});

it('[REC-08] creates due auto_create transaction once even when scheduler runs twice [BR-G02]', function () {
    $this->travelTo('2026-10-31 06:00:00');

    $rule = RecurringRule::factory()->create([
        'family_id' => $this->golden->family->id,
        'type' => TransactionType::Expense,
        'amount' => 450_000,
        'wallet_id' => $this->golden->wallets['BCA']->id,
        'category_id' => $this->golden->categories['Makanan']->id,
        'note' => 'Internet',
        'frequency' => RecurringFrequency::Monthly,
        'interval' => 1,
        'day_of_month' => 31,
        'next_run_at' => '2026-10-31',
        'auto_create' => true,
        'created_by' => $this->golden->ayah->id,
    ]);

    $this->artisan('recurring:process')->assertSuccessful();
    $this->artisan('recurring:process')->assertSuccessful();

    expect(Transaction::query()->where('recurring_rule_id', $rule->id)->count())->toBe(1)
        ->and($rule->fresh()->next_run_at->toDateString())->toBe('2026-11-30');

    $this->assertDatabaseHas('transactions', [
        'recurring_rule_id' => $rule->id,
        'source' => TransactionSource::Recurring->value,
        'amount' => 450_000,
        'date' => '2026-10-31',
    ]);
});

it('[REC-09] clamps day_of_month 31 to Feb 28 then restores Mar 31 via scheduler [BR-G01]', function () {
    $this->travelTo('2026-01-31 06:00:00');

    $rule = RecurringRule::factory()->create([
        'family_id' => $this->golden->family->id,
        'wallet_id' => $this->golden->wallets['BCA']->id,
        'category_id' => $this->golden->categories['Makanan']->id,
        'frequency' => RecurringFrequency::Monthly,
        'day_of_month' => 31,
        'next_run_at' => '2026-01-31',
        'auto_create' => true,
        'created_by' => $this->golden->ayah->id,
    ]);

    $this->artisan('recurring:process')->assertSuccessful();
    expect($rule->fresh()->next_run_at->toDateString())->toBe('2026-02-28');

    $this->travelTo('2026-02-28 06:00:00');
    $this->artisan('recurring:process')->assertSuccessful();
    expect($rule->fresh()->next_run_at->toDateString())->toBe('2026-03-31');
});

it('[REC-10] sends reminder once without creating transaction when auto_create is false [BR-G03]', function () {
    $this->travelTo('2026-11-02 06:00:00');

    $rule = RecurringRule::factory()->create([
        'family_id' => $this->golden->family->id,
        'wallet_id' => $this->golden->wallets['BCA']->id,
        'category_id' => $this->golden->categories['Makanan']->id,
        'next_run_at' => '2026-11-05',
        'auto_create' => false,
        'remind_days_before' => 3,
        'created_by' => $this->golden->ibu->id,
    ]);

    $this->artisan('recurring:process')->assertSuccessful();
    $this->artisan('recurring:process')->assertSuccessful();

    expect(Transaction::query()->where('recurring_rule_id', $rule->id)->count())->toBe(0);
    Notification::assertSentToTimes($this->golden->ibu, RecurringReminderNotification::class, 1);
});

it('[REC-11] deactivates rules that have passed end_at [BR-G04]', function () {
    $this->travelTo('2026-11-05 06:00:00');

    $rule = RecurringRule::factory()->create([
        'family_id' => $this->golden->family->id,
        'wallet_id' => $this->golden->wallets['BCA']->id,
        'category_id' => $this->golden->categories['Makanan']->id,
        'next_run_at' => '2026-11-05',
        'end_at' => '2026-11-01',
        'auto_create' => true,
        'created_by' => $this->golden->ayah->id,
    ]);

    $this->artisan('recurring:process')->assertSuccessful();

    expect($rule->fresh()->is_active)->toBeFalse()
        ->and(Transaction::query()->where('recurring_rule_id', $rule->id)->count())->toBe(0);
});

it('[REC-12] pauses rule and notifies creator when wallet or category is archived [BR-G04]', function () {
    $this->travelTo('2026-10-31 06:00:00');

    $this->golden->wallets['Tunai']->update(['is_archived' => true]);

    $rule = RecurringRule::factory()->create([
        'family_id' => $this->golden->family->id,
        'wallet_id' => $this->golden->wallets['Tunai']->id,
        'category_id' => $this->golden->categories['Makanan']->id,
        'next_run_at' => '2026-10-31',
        'auto_create' => true,
        'created_by' => $this->golden->ayah->id,
    ]);

    $this->artisan('recurring:process')->assertSuccessful();

    $fresh = $rule->fresh();
    expect($fresh->is_active)->toBeFalse()
        ->and($fresh->paused_reason)->not->toBeNull()
        ->and(Transaction::query()->where('recurring_rule_id', $rule->id)->count())->toBe(0);

    Notification::assertSentTo($this->golden->ayah, RecurringPausedNotification::class);
});
