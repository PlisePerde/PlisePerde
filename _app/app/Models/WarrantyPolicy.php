<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WarrantyComponent;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $product_id
 * @property int|null $option_id
 * @property int|null $category_id
 * @property WarrantyComponent $component_key
 * @property int $warranty_months
 * @property bool $is_active
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['product_id', 'option_id', 'category_id', 'component_key', 'warranty_months', 'is_active'])]
final class WarrantyPolicy extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    use HasPublicId;

    #[\Override]
    protected $table = 'warranty_policies';

    protected function casts(): array
    {
        return [
            'component_key' => WarrantyComponent::class,
            'is_active' => 'boolean',
        ];
    }
}
