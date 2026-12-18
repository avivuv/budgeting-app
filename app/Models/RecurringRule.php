<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecurringFrequency;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToFamily;
use App\Models\Concerns\LogsFamilyActivity;
use Carbon\CarbonImmutable;
use Database\Factories\RecurringRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Recurring transaction rule & bill reminder (docs/11 §G).
 *
 * @property int $id
 * @property int $family_id
 * @property TransactionType $type
 * @property int $amount
 * @property int $wallet_id
 * @property int $category_id
 * @property string|null $note
 * @property RecurringFrequency $frequency
 * @property int $interval
 * @property int|null $day_of_month
 * @property CarbonImmutable $next_run_at
 * @property CarbonImmutable|null $end_at
 * @property bool $auto_create
 * @property int $remind_days_before
 * @property bool $is_active
 * @property string|null $paused_reason
 * @property CarbonImmutable|null $last_run_at
 * @property CarbonImmutable|null $last_reminded_for_date
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Wallet $wallet
 * @property-read Category $category
 * @property-read User $creator
 */
#[Fillable([
    'type',
    'amount',
    'wallet_id',
    'category_id',
    'note',
    'frequency',
    'interval',
    'day_of_month',
    'next_run_at',
    'end_at',
    'auto_create',
    'remind_days_before',
    'is_active',
    'paused_reason',
    'last_run_at',
    'last_reminded_for_date',
    'created_by',
])]
class RecurringRule extends Model
{
    /** @use HasFactory<RecurringRuleFactory> */
    use BelongsToFamily, HasFactory, LogsFamilyActivity;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'interval' => 1,
        'auto_create' => true,
        'remind_days_before' => 0,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'integer',
            'frequency' => RecurringFrequency::class,
            'interval' => 'integer',
            'day_of_month' => 'integer',
            'next_run_at' => 'immutable_date:Y-m-d',
            'end_at' => 'immutable_date:Y-m-d',
            'auto_create' => 'boolean',
            'remind_days_before' => 'integer',
            'is_active' => 'boolean',
            'last_run_at' => 'immutable_date:Y-m-d',
            'last_reminded_for_date' => 'immutable_date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Wallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'recurring_rule_id');
    }
}
