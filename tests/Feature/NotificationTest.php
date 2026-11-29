<?php

use App\Notifications\BudgetThresholdNotification;
use App\Services\Budget\BudgetService;
use App\Services\Report\PeriodService;
use Illuminate\Support\Facades\Notification;
use Tests\Fixtures\GoldenFamily;

beforeEach(function () {
    $this->travelTo('2026-10-31 12:00:00');
    $this->golden = GoldenFamily::seed();
    // Real database notifications (queue is sync in tests).
    app(BudgetService::class)->set($this->golden->categories['Makanan']->id, app(PeriodService::class)->current(), 800_000);
});

// Feed, read and ownership: tests/Feature/Api/V1/NotificationTest.php (NOT-xx).

it('emails the budget alert too', function () {
    Notification::fake();
    app(BudgetService::class)->set($this->golden->categories['Transportasi']->id, app(PeriodService::class)->current(), 50_000);

    Notification::assertSentTo(
        $this->golden->ayah,
        BudgetThresholdNotification::class,
        fn ($notification, array $channels) => in_array('mail', $channels, true) && $notification->threshold === 100,
    );
});
