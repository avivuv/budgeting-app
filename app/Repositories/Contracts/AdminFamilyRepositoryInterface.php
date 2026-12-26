<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Family;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AdminFamilyRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Family> */
    public function listing(string $search, ?string $status): LengthAwarePaginator;

    public function find(int $id): Family;

    public function lock(int $id): Family;

    public function update(Family $family, ?int $quota, ?bool $suspended): Family;

    /** @return Collection<int, int> */
    public function expiredIds(CarbonInterface $before): Collection;

    public function lockExpired(int $id, CarbonInterface $before): ?Family;

    /** @return list<string> */
    public function receiptPaths(Family $family): array;

    public function purge(Family $family): void;
}
