<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PriceMatrixStatus;
use App\Models\Concerns\HasPublicId;
use App\Observers\PriceVersionObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property string $code_key
 * @property string $name
 * @property PriceMatrixStatus $status
 * @property Carbon|null $imported_at
 * @property int|null $imported_by_user_id
 * @property string|null $source_file_name
 * @property Carbon|null $activate_at
 */
#[ObservedBy(PriceVersionObserver::class)]
#[Fillable(['product_id', 'code_key', 'name', 'status', 'imported_at', 'imported_by_user_id', 'source_file_name'])]
final class PriceMatrix extends Model
{
    use HasPublicId;

    #[\Override]
    protected $table = 'price_matrices';

    protected function casts(): array
    {
        return [
            'status' => PriceMatrixStatus::class,
            'imported_at' => 'datetime',
            'activate_at' => 'datetime',
        ];
    }

    /**
     * The versions of one price table ("family-v1", "family-v2"); `%` and `_` in the family name match themselves.
     *
     * @param  Builder<PriceMatrix>  $query
     */
    #[Scope]
    protected function inFamily(Builder $query, string $family): void
    {
        $query->whereRaw("code_key like ? escape '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $family).'-v%']);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * @return HasMany<PriceMatrixCell, $this>
     */
    public function cells(): HasMany
    {
        return $this->hasMany(PriceMatrixCell::class, 'price_matrix_id');
    }
}
