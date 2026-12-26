<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property int $family_id
 * @property int $user_id
 * @property int $chat_id
 * @property int|null $message_id
 * @property string $kind
 * @property string $status
 * @property array<string, mixed> $payload
 * @property int|null $transaction_id
 * @property int|null $receipt_id
 * @property CarbonImmutable $expires_at
 */
class TelegramDraft extends Model
{
    use BelongsToFamily;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array', 'chat_id' => 'integer', 'message_id' => 'integer', 'expires_at' => 'immutable_datetime'];
    }
}
