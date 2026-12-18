<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Family\FamilySettingsRequest;
use App\Models\User;
use App\Services\Family\FamilyService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Family notification & summary preferences (docs/api-contracts/summaries.md).
 */
class FamilySettingsController extends Controller
{
    public function __construct(
        private readonly FamilyService $families,
        private readonly TenantContext $tenant,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $family = $this->tenant->get();
        $canManage = $this->families->roleOf($family, $user)?->canManage() ?? false;

        return response()->json([
            'data' => $this->families->summaryPreferences($family),
            'meta' => [
                'can_manage' => $canManage,
            ],
        ]);
    }

    public function update(FamilySettingsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $family = $this->tenant->get();

        if (! ($this->families->roleOf($family, $user)?->canManage() ?? false)) {
            abort(403, 'Kamu tidak punya akses untuk aksi ini.');
        }

        /** @var array<string, bool> $validated */
        $validated = $request->validated();

        return response()->json([
            'message' => 'Pengaturan keluarga disimpan.',
            'data' => $this->families->updateSummaryPreferences($family, $validated),
        ]);
    }
}
