<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\AdminFamilyData;
use App\Models\Family;
use App\Models\User;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Repositories\Contracts\AdminFamilyRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AdminFamilyService
{
    public function __construct(
        private readonly AdminFamilyRepositoryInterface $families,
        private readonly ActivityRepositoryInterface $activities,
    ) {}

    /** @return LengthAwarePaginator<int, Family> */
    public function listing(string $search, ?string $status): LengthAwarePaginator
    {
        return $this->families->listing($search, $status);
    }

    public function update(int $id, AdminFamilyData $data, User $actor): Family
    {
        abort_unless($actor->is_super_admin, 403);

        return DB::transaction(function () use ($id, $data, $actor): Family {
            $family = $this->families->lock($id);
            $quota = $family->receipt_quota_monthly;
            $suspended = $family->isSuspended();
            $updated = $this->families->update($family, $data->receipt_quota_monthly, $data->suspended);

            if ($quota !== $updated->receipt_quota_monthly || $suspended !== $updated->isSuspended()) {
                $this->activities->record($id, $updated, $actor, 'admin_updated', __('admin.audit', [
                    'old_quota' => $quota,
                    'quota' => $updated->receipt_quota_monthly,
                    'status' => $updated->isSuspended() ? __('admin.suspended') : __('admin.active'),
                ]));
            }

            return $updated;
        });
    }
}
