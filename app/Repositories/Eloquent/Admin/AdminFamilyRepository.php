<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Admin;

use App\Models\Activity;
use App\Models\Family;
use App\Repositories\Contracts\AdminFamilyRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Explicit cross-tenant administration and retention; no tenant data is returned to ordinary members. */
class AdminFamilyRepository implements AdminFamilyRepositoryInterface
{
    public function listing(string $search, ?string $status): LengthAwarePaginator
    {
        return Family::query()->withCount('members')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%')))
            ->when($status === 'active', fn ($query) => $query->whereNull('suspended_at'))
            ->when($status === 'suspended', fn ($query) => $query->whereNotNull('suspended_at'))
            ->orderByDesc('id')->paginate(20)->withQueryString();
    }

    public function find(int $id): Family
    {
        return Family::query()->withCount('members')->findOrFail($id);
    }

    public function lock(int $id): Family
    {
        return Family::query()->lockForUpdate()->findOrFail($id);
    }

    public function update(Family $family, ?int $quota, ?bool $suspended): Family
    {
        if ($quota !== null) {
            $family->receipt_quota_monthly = $quota;
        }
        if ($suspended !== null) {
            $family->forceFill(['suspended_at' => $suspended ? ($family->suspended_at ?? now()) : null]);
        }
        $family->save();

        return $this->find($family->id);
    }

    public function expiredIds(CarbonInterface $before): Collection
    {
        return Family::onlyTrashed()->where('deleted_at', '<=', $before)->orderBy('id')->pluck('id');
    }

    public function lockExpired(int $id, CarbonInterface $before): ?Family
    {
        return Family::onlyTrashed()->where('deleted_at', '<=', $before)->lockForUpdate()->find($id);
    }

    public function receiptPaths(Family $family): array
    {
        // BR-I08: explicit family filter during permanent deletion, including trashed tenants.
        $paths = [];
        foreach (DB::table('receipts')->where('family_id', $family->id)->whereNotNull('file_path')->pluck('file_path') as $path) {
            if (! is_string($path)) {
                throw new \UnexpectedValueException('Invalid receipt file path.');
            }
            $paths[] = $path;
        }

        return $paths;
    }

    public function purge(Family $family): void
    {
        // Delete dependants first: wallets/categories have restrictive foreign keys.
        // Every cross-tenant query is restricted to this expired family.
        DB::table('telegram_drafts')->where('family_id', $family->id)->delete();
        DB::table('transactions')->where('family_id', $family->id)->delete();
        DB::table('recurring_rules')->where('family_id', $family->id)->delete();
        DB::table('receipts')->where('family_id', $family->id)->delete();
        DB::table('saving_goals')->where('family_id', $family->id)->delete();
        DB::table('budgets')->where('family_id', $family->id)->delete();
        DB::table('categories')->where('family_id', $family->id)->update(['parent_id' => null]);
        DB::table('categories')->where('family_id', $family->id)->delete();
        DB::table('wallets')->where('family_id', $family->id)->delete();
        DB::table('notifications')->where('data->family_id', $family->id)->delete();
        Activity::query()->where('family_id', $family->id)->delete();
        $family->forceDelete();
    }
}
