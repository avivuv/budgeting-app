<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Global encrypted delivery envelope; target_* references determine authorization at delivery.
 *
 * @property int $id
 * @property int $chat_id
 * @property int|null $target_family_id
 * @property int|null $target_user_id
 * @property string|null $draft_id
 * @property string $method
 * @property array<string, mixed> $payload
 * @property mixed $sent_at
 */
class TelegramOutbox extends Model
{
    protected $table = 'telegram_outbox';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array', 'sent_at' => 'immutable_datetime', 'chat_id' => 'integer'];
    }
}
