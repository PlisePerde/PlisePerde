<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PriceHistorySource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $variant_id
 * @property string $currency_code
 * @property int $amount_minor
 * @property int|null $entered_amount_minor
 * @property PriceHistorySource $source
 * @property int|null $promotion_id
 * @property Carbon $effective_from
 * @property Carbon|null $effective_until
 * @property Carbon|null $created_at
 */
#[Fillable(['product_id', 'variant_id', 'currency_code', 'amount_minor', 'entered_amount_minor', 'source', 'promotion_id', 'effective_from', 'effective_until'])]
final class PriceHistory extends Model
{
    #[\Override]
    protected $table = 'price_history';

    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'source' => PriceHistorySource::class,
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
