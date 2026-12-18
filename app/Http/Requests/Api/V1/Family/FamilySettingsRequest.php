<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Family;

use Illuminate\Foundation\Http\FormRequest;

class FamilySettingsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'weekly_summary_enabled' => ['sometimes', 'boolean'],
            'monthly_summary_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
