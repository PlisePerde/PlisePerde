<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MaterialUnit;
use App\Exceptions\Inventory\MaterialUnitLockedException;
use App\Models\Concerns\RecordsAudit;
use App\Services\Catalog\SkuNormalizer;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $code_key
 * @property string $name
 * @property string $kind
 * @property MaterialUnit $unit
 * @property bool $has_lot_tracking
 * @property int|null $low_stock_threshold_qty
 * @property int|null $critical_stock_threshold_qty
 * @property int $default_waste_bp
 * @property int|null $roll_width_mm
 * @property int|null $reorder_level_qty
 * @property int|null $cost_numerator_minor
 * @property bool $is_active
 */
#[Fillable(['code_key', 'name', 'kind', 'unit', 'has_lot_tracking', 'low_stock_threshold_qty', 'critical_stock_threshold_qty', 'default_waste_bp', 'roll_width_mm', 'is_active', 'reorder_level_qty'])]
final class Material extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'inventory';

    /**
     * The unit is fixed once stock has moved (STK-03): every stored quantity is in that unit.
     */
    protected static function booted(): void
    {
        self::updating(static function (Material $material): void {
            if ($material->isDirty('unit') && DB::table('inventory_movements')->where('material_id', $material->id)->exists()) {
                throw MaterialUnitLockedException::for($material->code_key);
            }
        });
    }

    protected function casts(): array
    {
        return ['unit' => MaterialUnit::class, 'has_lot_tracking' => 'boolean', 'is_active' => 'boolean'];
    }

    /**
     * @return HasOne<InventoryLevel, $this>
     */
    public function level(): HasOne
    {
        return $this->hasOne(InventoryLevel::class);
    }

    /**
     * Admin URLs carry the readable code, never the internal id (ADM-03).
     */
    public function getRouteKeyName(): string
    {
        return 'code_key';
    }

    /**
     * The address carries the code in lower case (URL-02), so the link the panel builds is already the canonical one and costs no redirect.
     */
    #[\Override]
    public function getRouteKey(): string
    {
        return Str::lower((string) $this->code_key);
    }

    /**
     * Addresses are lower case (URL-02) while a stock code is upper case (SkuNormalizer): the code is folded before the lookup, so the
     * panel opens the same material on SQLite and MySQL (TD-110).
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    #[\Override]
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null && $field !== 'code_key') {
            return parent::resolveRouteBinding($value, $field);
        }

        return $this->where('code_key', SkuNormalizer::fold((string) $value))->first();
    }

    /**
     * Filament resolves a panel record through the query hook, not resolveRouteBinding(): fold the code here too.
     *
     * @param  Builder  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder
     */
    #[\Override]
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if ($field === null || $field === 'code_key') {
            return $query->where($this->qualifyColumn('code_key'), SkuNormalizer::fold((string) $value));
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }
}
