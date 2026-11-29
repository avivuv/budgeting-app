<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\ApiTokenRequest;
use App\Http\Resources\ApiTokenResource;
use App\Models\User;
use App\Services\User\ApiTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Personal API tokens of the signed-in user (docs/api-contracts/settings.md).
 * The plain-text token is returned once, on creation.
 */
class ApiTokenController extends Controller
{
    public function __construct(private readonly ApiTokenService $tokens) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return ApiTokenResource::collection($this->tokens->list($user));
    }

    public function store(ApiTokenRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $new = $this->tokens->create($user, $request->tokenName(), $request->canWrite());

        return response()->json([
            'message' => 'Token dibuat. Salin sekarang, token tidak akan ditampilkan lagi.',
            'data' => [
                ...(new ApiTokenResource($new->accessToken))->resolve($request),
                /** Shown only in this response. */
                'plain_text_token' => $new->plainTextToken,
            ],
        ], 201);
    }

    public function destroy(Request $request, int $token): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($this->tokens->revoke($user, $token), 404);

        return response()->noContent();
    }
}
