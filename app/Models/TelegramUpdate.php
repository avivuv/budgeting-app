<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Global encrypted ingress envelope, never exposed through the web API.
 *
 * @property int $id
 * @property array<string, mixed> $payload
 * @property mixed $processed_at
 */
class TelegramUpdate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array', 'processed_at' => 'immutable_datetime'];
    }
}
