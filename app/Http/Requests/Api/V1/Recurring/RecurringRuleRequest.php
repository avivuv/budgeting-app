<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Recurring;

use App\DTOs\Recurring\RecurringRuleData;
use App\Enums\RecurringFrequency;
use App\Enums\TransactionType;
use App\Http\Requests\Concerns\ParsesAmounts;
use App\Support\Money\AmountParser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecurringRuleRequest extends FormRequest
{
    use ParsesAmounts;

    protected function prepareForValidation(): void
    {
        $this->parseAmounts(['amount']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([TransactionType::Income->value, TransactionType::Expense->value])],
            'amount' => ['required', 'integer', 'min:1', 'max:'.AmountParser::MAX],
            'wallet_id' => ['required', 'integer', 'min:1'],
            'category_id' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
            'frequency' => ['required', Rule::enum(RecurringFrequency::class)],
            'interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'day_of_month' => ['nullable', 'integer', 'min:1', 'max:31'],
            'next_run_at' => ['required', 'date_format:Y-m-d'],
            'end_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:next_run_at'],
            'auto_create' => ['nullable', 'boolean'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis',
            'amount' => 'nominal',
            'wallet_id' => 'dompet',
            'category_id' => 'kategori',
            'note' => 'catatan',
            'frequency' => 'frekuensi',
            'interval' => 'interval',
            'day_of_month' => 'tanggal dalam bulan',
            'next_run_at' => 'tanggal berikutnya',
            'end_at' => 'tanggal berakhir',
            'auto_create' => 'buat otomatis',
            'remind_days_before' => 'pengingat',
        ];
    }

    public function toData(): RecurringRuleData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return RecurringRuleData::from([
            ...$validated,
            'interval' => $validated['interval'] ?? 1,
            'auto_create' => $validated['auto_create'] ?? true,
            'remind_days_before' => $validated['remind_days_before'] ?? 0,
        ]);
    }
}
