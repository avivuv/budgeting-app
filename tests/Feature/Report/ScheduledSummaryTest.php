<?php

use App\Enums\FamilyRole;
use App\Models\User;
use App\Notifications\ScheduledSummaryNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\GoldenFamily;

/*
| Scenarios: docs/test-cases/summaries.md · Contract: docs/api-contracts/summaries.md
*/

beforeEach(function () {
    Notification::fake();
    $this->golden = GoldenFamily::seed();
});

describe('positive', function () {
    it('[SUM-01] allows owner to read and update summary preferences', function () {
        Sanctum::actingAs($this->golden->ayah, ['read', 'write']);

        $this->getJson('/api/v1/family/settings')
            ->assertOk()
            ->assertJsonPath('data.weekly_summary_enabled', true)
            ->assertJsonPath('data.monthly_summary_enabled', true)
            ->assertJsonPath('meta.can_manage', true);

        $this->patchJson('/api/v1/family/settings', [
            'weekly_summary_enabled' => false,
            'monthly_summary_enabled' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.weekly_summary_enabled', false)
            ->assertJsonPath('data.monthly_summary_enabled', true);

        $this->getJson('/api/v1/family/settings')
            ->assertOk()
            ->assertJsonPath('data.weekly_summary_enabled', false);
    });

    it('[SUM-02] sends weekly summary on Monday for the previous week', function () {
        // Monday, 2 Nov 2026 -> summarizes 26 Oct - 1 Nov 2026.
        $this->travelTo('2026-11-02 07:00:00');

        $this->artisan('summaries:send')->assertSuccessful();

        Notification::assertSentTo(
            $this->golden->ayah,
            ScheduledSummaryNotification::class,
            fn (ScheduledSummaryNotification $n): bool => $n->kind === 'weekly_summary'
                && $n->from === '2026-10-26'
                && $n->to === '2026-11-01',
        );
        Notification::assertSentTo($this->golden->ibu, ScheduledSummaryNotification::class);
    });

    it('[SUM-03] sends monthly summary on period start day with golden totals', function () {
        // Sunday, 1 Nov 2026 (period_start_day = 1) -> summarizes Oct 2026.
        $this->travelTo('2026-11-01 07:00:00');

        $this->artisan('summaries:send')->assertSuccessful();

        Notification::assertSentTo(
            $this->golden->ayah,
            ScheduledSummaryNotification::class,
            fn (ScheduledSummaryNotification $n): bool => $n->kind === 'monthly_summary'
                && $n->from === '2026-10-01'
                && $n->to === '2026-10-31'
                && $n->incomeFormatted === 'Rp 8.000.000'
                && $n->expenseFormatted === 'Rp 2.287.500',
        );
    });

    it('[SUM-04] sends each summary at most once per period when command runs twice', function () {
        $this->travelTo('2026-11-02 07:00:00');

        $this->artisan('summaries:send')->assertSuccessful();
        $this->artisan('summaries:send')->assertSuccessful();

        Notification::assertSentToTimes($this->golden->ayah, ScheduledSummaryNotification::class, 1);
    });

    it('[SUM-05] skips weekly summary when disabled in family settings', function () {
        $this->golden->family->update([
            'settings' => ['weekly_summary_enabled' => false, 'monthly_summary_enabled' => true],
        ]);
        $this->travelTo('2026-11-02 07:00:00');

        $this->artisan('summaries:send')->assertSuccessful();

        Notification::assertNothingSent();
    });
});

describe('negative', function () {
    it('[SUM-21] blocks member and viewer from updating family summary preferences [BR-B09]', function () {
        Sanctum::actingAs($this->golden->ibu, ['read', 'write']);
        $this->patchJson('/api/v1/family/settings', ['weekly_summary_enabled' => false])->assertForbidden();

        $viewer = User::factory()->create();
        addMember($this->golden->family, FamilyRole::Viewer, $viewer);
        Sanctum::actingAs($viewer, ['read', 'write']);
        $this->patchJson('/api/v1/family/settings', ['weekly_summary_enabled' => false])->assertForbidden();
    });

    it('[SUM-22] blocks read-only token from updating family summary preferences', function () {
        Sanctum::actingAs($this->golden->ayah, ['read']);

        $this->patchJson('/api/v1/family/settings', ['weekly_summary_enabled' => false])->assertForbidden();
    });

    it('[SUM-23] sends nothing on a day that is neither Monday nor period start', function () {
        // Wednesday, 4 Nov 2026.
        $this->travelTo('2026-11-04 07:00:00');

        $this->artisan('summaries:send')->assertSuccessful();

        Notification::assertNothingSent();
    });
});
