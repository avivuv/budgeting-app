<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\CategorySliceData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Spending of one parent category, sub-categories included (BR-E04, widget `categories`).
 *
 * @mixin CategorySliceData
 */
class CategorySliceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'category_id' => $this->categoryId,
            'name' => $this->name,
            'color' => $this->color,
            'icon' => $this->icon,
            'amount' => $this->amount,
            'formatted' => $this->formatted,
            'percentage' => $this->percentage,
        ];
    }
}
