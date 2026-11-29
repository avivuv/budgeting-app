<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\MoneyData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Income, expense and their difference over a report's range (BR-B11).
 *
 * @property array{income: MoneyData, expense: MoneyData, net: MoneyData} $resource
 */
class ReportTotalsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'income' => new MoneyResource($this->resource['income']),
            'expense' => new MoneyResource($this->resource['expense']),
            'net' => new MoneyResource($this->resource['net']),
        ];
    }
}
