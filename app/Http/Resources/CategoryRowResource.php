<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Report\CategoryRowData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One parent category in the categories report, its children included
 * (BR-E04), compared with the range before it of the same length.
 *
 * @mixin CategoryRowData
 */
class CategoryRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'amount' => new MoneyResource($this->amount),
            /** Share of the total, in percent. */
            'share' => $this->share,
            'previous' => new MoneyResource($this->previous),
            /** Change against `previous` in percent; null when it was 0 (BR-A05). */
            'change' => $this->change,
            'count' => $this->count,
            /**
             * Sub-categories, same shape (their `children` is empty).
             *
             * @var list<array{id: int, name: string, color: string|null, amount: array{amount: int, formatted: string}, share: float|null, previous: array{amount: int, formatted: string}, change: float|null, count: int, children: list<mixed>}>
             */
            'children' => array_map(
                fn (CategoryRowData $child): array => (new self($child))->resolve($request),
                $this->children,
            ),
        ];
    }
}
