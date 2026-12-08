<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A stock count session (STK-35), written only by StockCountService.
 *
 * @property int $id
 * @property string $public_id
 * @property string $status
 * @property string|null $note
 * @property Carbon $created_at
 * @property Carbon|null $closed_at
 */
final class StockCountSession extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }
}
