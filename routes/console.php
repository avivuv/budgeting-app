<?php

use Illuminate\Support\Facades\Schedule;

// Keep activity log for ACTIVITYLOG_RETENTION_DAYS (default 30 days) only.

Schedule::command('activitylog:clean --force')->dailyAt('01:00')->onOneServer();

// Daily backup of both databases and uploaded files (docs/10-local-development.md, section 8).

Schedule::command('backup:clean')->dailyAt('01:30')->onOneServer();

Schedule::command('backup:run')->dailyAt('02:00')->onOneServer();

// BR-I08: permanently delete families after the full 30-day retention window.
Schedule::command('families:purge')->dailyAt('03:00')->onOneServer()->withoutOverlapping();
Schedule::command('telegram:cleanup')->hourly()->onOneServer()->withoutOverlapping();

// Receipt drafts expire after 24 hours; stale files are deleted after 7 days (BR-H10).

Schedule::command('receipts:expire')->hourly()->onOneServer();

// Process due recurring transactions and send bill reminders daily (BR-G01..G04).

Schedule::command('recurring:process')->dailyAt('06:00')->onOneServer();

// Send weekly (Monday) and monthly (period start) summary digests.

Schedule::command('summaries:send')->dailyAt('07:00')->onOneServer();
