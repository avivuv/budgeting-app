<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminFamilyRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'receipt_quota_monthly' => ['required_without:suspended', 'integer', 'min:0', 'max:1000000'],
            'suspended' => ['required_without:receipt_quota_monthly', 'boolean'],
        ];
    }
}
