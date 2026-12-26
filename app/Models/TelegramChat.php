<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $family_id
 * @property int $chat_id
 * @property string $title
 * @property bool $is_active
 */
class TelegramChat extends Model
{
    use BelongsToFamily;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['chat_id' => 'integer', 'is_active' => 'boolean'];
    }
}
