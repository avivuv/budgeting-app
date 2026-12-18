<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Recurring\RecurringSchedulerService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Process due recurring rules and send bill reminders (BR-G01..G04).
 */
#[Signature('recurring:process')]
#[Description('Process due recurring transaction rules and send upcoming bill reminders')]
class ProcessRecurringRulesCommand extends Command
{
    public function handle(RecurringSchedulerService $scheduler): int
    {
        $summary = $scheduler->processAllFamilies();

        $this->info(sprintf(
            '%d transaksi dibuat, %d pengingat dikirim, %d dijeda, %d berakhir.',
            $summary['created'],
            $summary['reminded'],
            $summary['paused'],
            $summary['ended'],
        ));

        return self::SUCCESS;
    }
}
