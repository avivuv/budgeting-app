<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Exceptions\DomainException;
use App\Jobs\ProcessTelegramUpdateJob;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TelegramUpdateService
{
    public function __construct(private readonly TelegramRepositoryInterface $telegram, private readonly TelegramBotService $bot, private readonly FamilyRepositoryInterface $families, private readonly TenantContext $tenant) {}

    /** @param array<string, mixed> $payload */
    public function accept(array $payload): int
    {
        $update = $this->telegram->acceptUpdate(hash('sha256', (string) config('telegram.token')), $payload);
        if ($update->processed_at === null) {
            ProcessTelegramUpdateJob::dispatch($update->id)->afterCommit();
        }

        return $update->id;
    }

    public function process(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $update = $this->telegram->lockUpdate($id);
            if (! $update || $update->processed_at !== null) {
                return;
            }
            try {
                DB::transaction(fn () => $this->bot->handle($update->payload));
            } catch (DomainException $e) {
                $this->bot->error($update->payload, $e->userMessage());
            } catch (AuthorizationException|ModelNotFoundException $e) {
                $this->bot->error($update->payload, __('telegram.forbidden'));
            } catch (ValidationException $e) {
                $this->bot->error($update->payload, (string) collect($e->errors())->flatten()->first());
            }
            $this->telegram->finishUpdate($update);
        });
    }

    public function cleanup(): void
    {
        $this->telegram->cleanup();
        foreach ($this->families->cleanupFamilies() as $family) {
            $this->tenant->run($family, fn () => $this->telegram->cleanupDrafts());
        }
    }
}
