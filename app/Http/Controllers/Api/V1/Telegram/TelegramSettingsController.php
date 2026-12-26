<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Telegram;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Telegram\TelegramLinkRequest;
use App\Http\Requests\Api\V1\Telegram\TelegramSettingsRequest;
use App\Http\Resources\TelegramLinkResource;
use App\Http\Resources\TelegramSettingsResource;
use App\Models\User;
use App\Services\Telegram\TelegramLinkService;
use App\Services\Telegram\TelegramSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TelegramSettingsController extends Controller
{
    public function __construct(private readonly TelegramLinkService $links, private readonly TelegramSettingsService $settings) {}

    public function show(Request $request): TelegramSettingsResource
    {
        /** @var User $user */ $user = $request->user();

        return new TelegramSettingsResource($this->settings->status($user));
    }

    public function store(TelegramLinkRequest $request): JsonResponse
    {
        /** @var User $user */ $user = $request->user();

        return (new TelegramLinkResource($this->links->create($user, $request->string('purpose')->toString())))->response()->setStatusCode(201);
    }

    public function update(TelegramSettingsRequest $request): TelegramSettingsResource
    {
        /** @var User $user */ $user = $request->user();
        /** @var array<string, bool> $values */ $values = $request->validated();

        return new TelegramSettingsResource($this->settings->update($user, $values));
    }

    public function destroy(Request $request): Response
    {
        /** @var User $user */ $user = $request->user();
        $this->links->unlink($user);

        return response()->noContent();
    }

    public function destroyGroup(Request $request, int $group): Response
    {
        /** @var User $user */ $user = $request->user();
        $this->settings->deleteGroup($user, $group);

        return response()->noContent();
    }
}
