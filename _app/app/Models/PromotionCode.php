<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One redeemable code of a coupon promotion. `code_key` is stored upper case (ASCII A-Z, 0-9, "-").
 *
 * @property int $id
 * @property int $promotion_id
 * @property string $code_key
 * @property bool $is_active
 */
#[Fillable(['promotion_id', 'code_key', 'is_active', 'usage_limit', 'usage_count', 'batch_key', 'created_at'])]
final class PromotionCode extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
