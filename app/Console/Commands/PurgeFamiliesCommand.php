<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Family\FamilyCleanupService;
use Illuminate\Console\Command;

class PurgeFamiliesCommand extends Command
{
    protected $signature = 'families:purge';

    protected $description = 'Hapus permanen keluarga yang sudah dihapus selama 30 hari (BR-I08).';

    public function handle(FamilyCleanupService $cleanup): int
    {
        $count = $cleanup->purgeExpired();
        $this->info("Keluarga dihapus permanen: {$count}.");

        return self::SUCCESS;
    }
}
