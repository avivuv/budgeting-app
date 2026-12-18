<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Report\ScheduledSummaryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Send weekly (Monday) and monthly (period start) summary digests.
 */
#[Signature('summaries:send {--type=all : weekly, monthly, or all}')]
#[Description('Send scheduled weekly and monthly financial summaries to families')]
class SendScheduledSummariesCommand extends Command
{
    public function handle(ScheduledSummaryService $summaries): int
    {
        $type = (string) $this->option('type');
        $result = $summaries->sendAllFamilies($type);

        $this->info("{$result['weekly']} ringkasan mingguan, {$result['monthly']} ringkasan bulanan terkirim.");

        return self::SUCCESS;
    }
}
