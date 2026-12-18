<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\RecurringRule;
use App\Support\Money\MoneyFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RecurringRule
 */
class RecurringRuleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $today = CarbonImmutable::today();

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'amount' => $this->amount,
            'amount_formatted' => MoneyFormatter::format($this->amount),
            'wallet_id' => $this->wallet_id,
            'wallet_name' => $this->wallet->name,
            'category_id' => $this->category_id,
            'category_name' => $this->category->name,
            'note' => $this->note,
            'frequency' => $this->frequency->value,
            'frequency_label' => $this->frequency->label(),
            'interval' => $this->interval,
            'day_of_month' => $this->day_of_month,
            'next_run_at' => $this->next_run_at->toDateString(),
            'next_run_at_formatted' => $this->next_run_at->translatedFormat('d M Y'),
            'end_at' => $this->end_at?->toDateString(),
            'end_at_formatted' => $this->end_at?->translatedFormat('d M Y'),
            'auto_create' => $this->auto_create,
            'remind_days_before' => $this->remind_days_before,
            'is_active' => $this->is_active,
            'paused_reason' => $this->paused_reason,
            'is_due' => $this->is_active && $this->next_run_at->lessThanOrEqualTo($today),
            'can_edit' => $user !== null && $user->can('update', $this->resource),
            'created_by' => $this->created_by,
            'creator_name' => $this->creator->name,
        ];
    }
}
