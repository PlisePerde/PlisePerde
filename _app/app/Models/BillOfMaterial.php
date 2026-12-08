<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One version of a made-to-measure product's recipe (URT-01). Active versions are never edited (SIP-11).
 *
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property int $version
 * @property string $status
 * @property string|null $notes
 * @property Carbon|null $activated_at
 */
#[Fillable(['product_id', 'version', 'status', 'active_key', 'notes', 'activated_at', 'superseded_at', 'created_by_user_id'])]
final class BillOfMaterial extends Model
{
    use HasPublicId;

    #[\Override]
    protected $table = 'bill_of_materials';

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'superseded_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
