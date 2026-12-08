<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PriceVersionObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $variant_id
 * @property string $currency_code
 * @property int $amount_minor
 * @property int $version
 * @property string|null $reason
 * @property int|null $created_by_user_id
 */
#[ObservedBy(PriceVersionObserver::class)]
#[Fillable(['variant_id', 'currency_code', 'amount_minor', 'version', 'reason', 'created_by_user_id'])]
final class VariantPrice extends Model
{
    #[\Override]
    protected $table = 'variant_prices';
}
