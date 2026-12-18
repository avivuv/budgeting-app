<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * One notification of the signed-in user (docs/api-contracts/notifications.md):
 * what it is about, so web and Android can open the right screen.
 *
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->data;

        return [
            'id' => (string) $this->id,
            /** @var string|null */
            'kind' => isset($data['kind']) ? (string) $data['kind'] : null,
            'title' => (string) ($data['title'] ?? 'Notifikasi'),
            'message' => (string) ($data['message'] ?? ''),
            /** @var int|null */
            'family_id' => isset($data['family_id']) ? (int) $data['family_id'] : null,
            /**
             * What the notification points at.
             *
             * @var array{budget_id?: int, period?: string, recurring_rule_id?: int, from?: string, to?: string}|null
             */
            'subject' => array_filter([
                'budget_id' => isset($data['budget_id']) ? (int) $data['budget_id'] : null,
                'period' => isset($data['period']) ? (string) $data['period'] : null,
                'recurring_rule_id' => isset($data['recurring_rule_id']) ? (int) $data['recurring_rule_id'] : null,
                'from' => isset($data['from']) ? (string) $data['from'] : null,
                'to' => isset($data['to']) ? (string) $data['to'] : null,
            ], fn (mixed $value): bool => $value !== null) ?: null,
            'read' => $this->read_at !== null,
            /** @var string|null */
            'created_at' => $this->created_at?->toIso8601String(),
            /** @var string|null */
            'created_at_human' => $this->created_at?->diffForHumans(),
        ];
    }
}
