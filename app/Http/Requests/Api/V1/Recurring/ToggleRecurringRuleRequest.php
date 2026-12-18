<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Recurring;

use Illuminate\Foundation\Http\FormRequest;

class ToggleRecurringRuleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
