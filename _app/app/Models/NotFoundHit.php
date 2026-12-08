<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $path_key
 * @property string $path
 * @property string|null $locale
 * @property int $hit_count
 * @property int $bot_hit_count
 * @property Carbon $first_seen_at
 * @property Carbon $last_seen_at
 * @property string|null $last_referrer_host
 * @property Carbon|null $resolved_at
 * @property int|null $redirect_id
 */
#[Fillable(['path_key', 'path', 'locale', 'hit_count', 'bot_hit_count', 'first_seen_at', 'last_seen_at', 'last_referrer_host', 'resolved_at', 'redirect_id'])]
final class NotFoundHit extends Model
{
    #[\Override]
    protected $table = 'not_found_hits';

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
