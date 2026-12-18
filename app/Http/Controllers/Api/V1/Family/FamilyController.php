<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Family;

use App\Http\Controllers\Api\V1\Auth\Concerns\RespondsWithMe;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\ConfirmPasswordRequest;
use App\Http\Requests\Api\V1\Family\FamilyRequest;
use App\Models\User;
use App\Services\Family\FamilyExportService;
use App\Services\Family\FamilyService;
use App\Services\Family\MembershipService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Create, switch, leave, export or delete a family (docs/api-contracts/family.md, family-data.md).
 */
class FamilyController extends Controller
{
    use RespondsWithMe;

    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyExportService $exporter,
        private readonly MembershipService $members,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * Onboarding: the creator becomes the only owner and the family becomes
     * active, with the default wallet and categories (BR-I01).
     */
    public function store(FamilyRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $family = $this->families->create($request->toData(), $user);

        return $this->me($user, stored: true)
            ->additional(['message' => "{$family->name} siap digunakan."])
            ->response()
            ->setStatusCode(201);
    }

    public function switch(Request $request, int $family): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Families the user does not belong to are "not found" (BR-I06).
        abort_if($this->families->switchTo($user, $family) === null, 404);

        return $this->me($user, stored: true)->response();
    }

    /**
     * BR-I01: the owner cannot leave; past transactions stay theirs (BR-I04).
     */
    public function leave(Request $request, int $family): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($this->members->leaveFamily($user, $family), 404);

        return $this->me($user, stored: true)->additional(['message' => 'Kamu telah keluar dari keluarga.'])->response();
    }

    /**
     * BR-I08: Owner exports all family data as a ZIP archive (JSON + CSV + receipts).
     */
    public function export(Request $request): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $family = $this->tenant->get();
        $zipPath = $this->exporter->exportZip($family, $user);
        $filename = "data-{$family->slug}-".now($family->timezone ?: 'Asia/Jakarta')->toDateString().'.zip';

        return response()
            ->download($zipPath, $filename, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * BR-I08: Owner soft-deletes a family (30-day retention).
     */
    public function destroy(ConfirmPasswordRequest $request, int $family): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($this->families->deleteFamily($user, $family), 404);

        return $this->me($user->refresh(), stored: true)
            ->additional(['message' => 'Keluarga dihapus. Data akan dihapus permanen setelah 30 hari.'])
            ->response();
    }
}
