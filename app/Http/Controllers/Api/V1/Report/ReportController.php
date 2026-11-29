<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Report;

use App\Enums\DashboardWidget;
use App\Enums\ReportTab;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Report\DashboardRequest;
use App\Http\Requests\Api\V1\Report\ReportRequest;
use App\Http\Resources\BudgetResource;
use App\Http\Resources\BudgetTotalsResource;
use App\Http\Resources\CashflowPointResource;
use App\Http\Resources\CashflowRowResource;
use App\Http\Resources\CategoryRowResource;
use App\Http\Resources\CategorySliceResource;
use App\Http\Resources\DashboardSummaryResource;
use App\Http\Resources\MemberRowResource;
use App\Http\Resources\MemberTotalResource;
use App\Http\Resources\PeriodResource;
use App\Http\Resources\RankedRowResource;
use App\Http\Resources\ReportTotalsResource;
use App\Http\Resources\SavingGoalItemResource;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\TrendPointResource;
use App\Http\Resources\WalletBalanceResource;
use App\Http\Resources\WalletMovementResource;
use App\Http\Resources\YearlyReportResource;
use App\Models\Transaction;
use App\Services\Budget\BudgetService;
use App\Services\Report\DashboardService;
use App\Services\Report\ExportService;
use App\Services\Report\ReportService;
use App\Services\Savings\SavingGoalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Summary, dashboard widgets, reports and exports (docs/api-contracts/reports.md).
 * Same services as the web pages and the bot, so the numbers match (INV-03).
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly ReportService $reports,
        private readonly ExportService $exports,
        private readonly BudgetService $budgets,
        private readonly SavingGoalService $goals,
    ) {}

    public function summary(DashboardRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Transaction::class);

        $period = $this->dashboard->startedPeriod($request->period());

        return response()->json(['data' => [
            'period' => new PeriodResource($this->dashboard->periodData($period)),
            'summary' => new DashboardSummaryResource($this->dashboard->summary($period, $request->scope())),
        ]]);
    }

    /**
     * One dashboard widget. Each one is a typed resource so clients get its
     * shape from the OpenAPI document (M4).
     */
    public function widget(DashboardRequest $request, DashboardWidget $widget): JsonResource
    {
        Gate::authorize('viewAny', Transaction::class);

        $period = $this->dashboard->startedPeriod($request->period());
        $scope = $request->scope();

        $resource = match ($widget) {
            DashboardWidget::Cashflow => CashflowPointResource::collection($this->dashboard->cashflow($period, $scope)),
            DashboardWidget::Categories => CategorySliceResource::collection($this->dashboard->categories($period, $scope)),
            DashboardWidget::Trend => TrendPointResource::collection($this->dashboard->trend($period, $scope)),
            DashboardWidget::Members => MemberTotalResource::collection($this->dashboard->members($period, $scope)),
            DashboardWidget::Wallets => WalletBalanceResource::collection($this->dashboard->walletBalances($period, $scope)),
            // Budgets are family-wide: the wallet/member filter does not apply.
            DashboardWidget::Budgets => BudgetResource::collection($this->budgets->overview($period)),
            DashboardWidget::Goals => SavingGoalItemResource::collection($this->goals->overview()),
            DashboardWidget::Recent => TransactionResource::collection($this->dashboard->recent($period, $scope)),
            DashboardWidget::Insights => new JsonResource($this->dashboard->insights($period, $scope)),
        };

        return $resource->additional([
            'meta' => ['period' => new PeriodResource($this->dashboard->periodData($period))],
        ]);
    }

    /**
     * One report. `rows` depends on the report (docs/api-contracts/reports.md);
     * each shape is a typed resource for the OpenAPI document (M4).
     */
    public function show(ReportRequest $request, ReportTab $report): JsonResponse
    {
        Gate::authorize('viewAny', Transaction::class);

        [$from, $to] = $request->range() ?? $this->reports->defaultRange();
        $built = $this->reports->build($report, $from, $to, $request->year(), $request->type());
        $rows = $built['rows'];

        $rows = match ($report) {
            ReportTab::Cashflow => CashflowRowResource::collection($rows),
            ReportTab::Categories => CategoryRowResource::collection($rows),
            ReportTab::Members => MemberRowResource::collection($rows),
            ReportTab::Wallets => WalletMovementResource::collection($rows),
            ReportTab::Budget => BudgetResource::collection($rows),
            ReportTab::Yearly => new YearlyReportResource($rows),
            ReportTab::Merchants, ReportTab::Tags => RankedRowResource::collection($rows),
        };

        return response()->json([
            'data' => [
                'tab' => $report,
                'title' => $report->label(),
                'from' => $built['from'],
                'to' => $built['to'],
                'range_label' => $built['rangeLabel'],
                'year' => (int) $built['year'],
                'type' => $request->type(),
                'totals' => new ReportTotalsResource($built['totals']),
                'rows' => $rows,
                /** Only for the budget report. */
                'budget_totals' => $built['budgetTotals'] !== null ? new BudgetTotalsResource($built['budgetTotals']) : null,
            ],
            'meta' => [
                /**
                 * Every report, in menu order.
                 *
                 * @var list<array{value: string, label: string}>
                 */
                'tabs' => array_map(fn (ReportTab $tab): array => ['value' => $tab->value, 'label' => $tab->label()], ReportTab::cases()),
                'presets' => $this->reports->presets(),
            ],
        ]);
    }

    /**
     * Excel or PDF of a report with the same filter (docs/07 §5.1).
     */
    public function export(ReportRequest $request, ReportTab $report): Response
    {
        Gate::authorize('viewAny', Transaction::class);

        [$from, $to] = $request->range() ?? $this->reports->defaultRange();

        return $request->exportFormat() === 'pdf'
            ? $this->exports->pdf($report, $from, $to, $request->year(), $request->type())
            : $this->exports->excel($report, $from, $to, $request->year(), $request->type());
    }
}
