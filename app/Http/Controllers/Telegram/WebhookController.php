<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(Request $request, TelegramUpdateService $updates): JsonResponse
    {
        $request->validate(['update_id' => ['required', 'integer', 'min:0']]);
        abort_unless(is_int($request->input('update_id')), 422);
        $updates->accept($request->all());

        return response()->json(['ok' => true]);
    }
}
