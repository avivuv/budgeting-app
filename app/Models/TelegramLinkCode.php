<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Global one-use routing credential; target_family_id is not a tenant scope.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $target_family_id
 * @property string $purpose
 * @property CarbonImmutable $expires_at
 */
class TelegramLinkCode extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }
}
