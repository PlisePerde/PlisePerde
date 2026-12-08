<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * "Tell me when it is back" subscription, read by the admin list. BackInStockService owns every write.
 *
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property string $recipient_key
 * @property string $locale
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $notified_at
 */
final class BackInStockSubscription extends Model
{
    use HasPublicId;

    #[\Override]
    protected $hidden = ['confirm_token_hash', 'cancel_token_hash', 'active_key'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'confirmed_at' => 'datetime', 'notified_at' => 'datetime'];
    }
}
