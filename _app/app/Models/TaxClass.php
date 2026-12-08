<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\Regions\TaxClassInUseException;
use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use App\Services\Regions\ProtectedTaxClasses;
use Database\Factories\TaxClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code_key
 * @property string $name
 * @property bool $is_active
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['code_key', 'name', 'is_active'])]
final class TaxClass extends Model
{
    public function getRouteKeyName(): string
    {
        return 'code_key';
    }

    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    /** @use HasFactory<TaxClassFactory> */
    use HasFactory;

    #[\Override]
    protected $table = 'tax_classes';

    protected static function booted(): void
    {
        self::updating(static function (self $class): void {
            if (! $class->isDirty('is_active') || $class->is_active) {
                return;
            }

            $products = app(ProtectedTaxClasses::class)->productCount((int) $class->getKey());

            if ($products > 0) {
                throw TaxClassInUseException::create($products);
            }
        });
    }

    /**
     * @return HasMany<ZoneTaxRule, $this>
     */
    public function rateHistory(): HasMany
    {
        return $this->hasMany(ZoneTaxRule::class, 'tax_class_id');
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
