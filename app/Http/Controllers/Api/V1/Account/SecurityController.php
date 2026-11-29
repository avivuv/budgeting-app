<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\ConfirmPasswordRequest;
use App\Http\Requests\Api\V1\Account\TwoFactorCodeRequest;
use App\Http\Resources\PasskeyResource;
use App\Models\User;
use App\Services\User\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Two-factor authentication and passkeys of the signed-in user
 * (docs/api-contracts/settings.md). Passkeys are registered from the
 * browser through the passkeys package endpoints (WebAuthn needs the session).
 */
class SecurityController extends Controller
{
    public function __construct(private readonly AccountService $account) {}

    public function enableTwoFactor(ConfirmPasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $setup = $this->account->startTwoFactor($user);

        return response()->json(['data' => [
            'qr_code_svg' => $setup['qr_code_svg'],
            /** Secret to type into the authenticator app when the QR cannot be scanned. */
            'setup_key' => (string) $setup['setup_key'],
            /** @var list<string> */
            'recovery_codes' => $setup['recovery_codes'],
        ]]);
    }

    public function confirmTwoFactor(TwoFactorCodeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->account->confirmTwoFactor($user, $request->code());

        return response()->json(['message' => 'Autentikasi dua faktor aktif.', 'data' => ['two_factor_enabled' => true]]);
    }

    public function disableTwoFactor(ConfirmPasswordRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->account->disableTwoFactor($user);

        return response()->noContent();
    }

    public function recoveryCodes(ConfirmPasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            /** @var list<string> */
            'data' => $this->account->regenerateRecoveryCodes($user),
        ]);
    }

    public function passkeys(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return PasskeyResource::collection($this->account->passkeys($user));
    }

    public function destroyPasskey(ConfirmPasswordRequest $request, int $id): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->account->deletePasskey($user, $id);

        return response()->noContent();
    }
}
