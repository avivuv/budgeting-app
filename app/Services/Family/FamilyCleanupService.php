<?php

declare(strict_types=1);

namespace App\Services\Family;

use App\Repositories\Contracts\AdminFamilyRepositoryInterface;
use App\Services\Storage\FileStorageService;
use Illuminate\Support\Facades\DB;

class FamilyCleanupService
{
    public function __construct(
        private readonly AdminFamilyRepositoryInterface $families,
        private readonly FileStorageService $files,
    ) {}

    public function purgeExpired(): int
    {
        $before = now()->subDays(30);
        $purged = 0;

        foreach ($this->families->expiredIds($before) as $id) {
            $purged += DB::transaction(function () use ($id, $before): int {
                $family = $this->families->lockExpired($id, $before);
                if ($family === null) {
                    return 0;
                }

                foreach ($this->families->receiptPaths($family) as $path) {
                    $this->files->delete($path);
                }

                // Storage first: retain metadata on failure, so the next run can retry.
                $this->families->purge($family);

                return 1;
            });
        }

        return $purged;
    }
}
