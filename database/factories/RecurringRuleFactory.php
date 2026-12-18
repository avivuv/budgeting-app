<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RecurringFrequency;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Family;
use App\Models\RecurringRule;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringRule>
 */
class RecurringRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'type' => TransactionType::Expense,
            'amount' => 100_000,
            'wallet_id' => Wallet::factory(),
            'category_id' => Category::factory(),
            'note' => 'Tagihan rutin',
            'frequency' => RecurringFrequency::Monthly,
            'interval' => 1,
            'day_of_month' => 1,
            'next_run_at' => now()->toDateString(),
            'end_at' => null,
            'auto_create' => true,
            'remind_days_before' => 0,
            'is_active' => true,
            'paused_reason' => null,
            'last_run_at' => null,
            'last_reminded_for_date' => null,
            'created_by' => User::factory(),
        ];
    }
}
