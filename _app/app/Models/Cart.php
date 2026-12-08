<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CartStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $user_id
 * @property string|null $guest_token_hash
 * @property int $zone_id
 * @property string $currency_code
 * @property string $locale
 * @property CartStatus $status
 * @property int $version
 * @property string|null $customer_note
 * @property int|null $merged_into_cart_id
 * @property int|null $fx_rate_id
 * @property Carbon $expires_at
 * @property Carbon|null $group_changed_at
 * @property int|null $service_province_id
 * @property int|null $service_district_id
 */
#[Fillable(['user_id', 'guest_token_hash', 'zone_id', 'currency_code', 'locale', 'status', 'version', 'customer_note', 'merged_into_cart_id', 'fx_rate_id', 'expires_at', 'group_changed_at'])]
final class Cart extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'group_changed_at' => 'datetime', 'status' => CartStatus::class, 'expires_at' => 'datetime'];
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * The lines in the order they were added.
     *
     * @return Collection<int, CartItem>
     */
    public function orderedItems(): Collection
    {
        return $this->items()->orderBy('id')->get();
    }
}
