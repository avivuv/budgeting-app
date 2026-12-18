<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Recurring;

use App\Enums\RecurringFrequency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Recurring\RecurringRuleRequest;
use App\Http\Requests\Api\V1\Recurring\ToggleRecurringRuleRequest;
use App\Http\Resources\RecurringRuleResource;
use App\Models\RecurringRule;
use App\Models\User;
use App\Services\Recurring\RecurringRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Recurring transactions & bill reminders (docs/api-contracts/recurring.md).
 */
class RecurringRuleController extends Controller
{
    public function __construct(private readonly RecurringRuleService $rules) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', RecurringRule::class);

        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => RecurringRuleResource::collection($this->rules->list())->resolve($request),
            'meta' => [
                'can_create' => $user->can('create', RecurringRule::class),
                'frequencies' => RecurringFrequency::options(),
            ],
        ]);
    }

    public function store(RecurringRuleRequest $request): JsonResponse
    {
        Gate::authorize('create', RecurringRule::class);

        /** @var User $user */
        $user = $request->user();

        $rule = $this->rules->create($request->toData(), $user);

        return response()->json([
            'data' => (new RecurringRuleResource($rule))->resolve($request),
        ], 201);
    }

    public function update(RecurringRuleRequest $request, RecurringRule $rule): JsonResponse
    {
        Gate::authorize('update', $rule);

        $rule = $this->rules->update($rule, $request->toData());

        return response()->json([
            'data' => (new RecurringRuleResource($rule))->resolve($request),
        ]);
    }

    public function toggle(ToggleRecurringRuleRequest $request, RecurringRule $rule): JsonResponse
    {
        Gate::authorize('toggle', $rule);

        $active = $request->has('is_active') ? $request->boolean('is_active') : null;
        $rule = $this->rules->toggle($rule, $active);

        return response()->json([
            'message' => $rule->is_active ? 'Aturan berulang diaktifkan.' : 'Aturan berulang dijeda.',
            'data' => (new RecurringRuleResource($rule))->resolve($request),
        ]);
    }

    /**
     * BR-G03: mark a bill/reminder as paid and advance next_run_at.
     */
    public function pay(Request $request, RecurringRule $rule): JsonResponse
    {
        Gate::authorize('pay', $rule);

        /** @var User $user */
        $user = $request->user();

        $transaction = $this->rules->markPaid($rule, $user);
        $freshRule = $rule->fresh(['wallet:id,name,is_archived', 'category:id,name,is_archived', 'creator:id,name']);

        return response()->json([
            'message' => 'Transaksi berulang dicatat.',
            'data' => [
                'rule' => (new RecurringRuleResource($freshRule))->resolve($request),
                'transaction_id' => $transaction->id,
            ],
        ]);
    }

    public function destroy(RecurringRule $rule): Response
    {
        Gate::authorize('delete', $rule);

        $this->rules->delete($rule);

        return response()->noContent();
    }
}
