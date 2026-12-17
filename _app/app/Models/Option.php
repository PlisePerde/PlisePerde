<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ColourFamily;
use App\Enums\LightTransmission;
use App\Enums\PriceAdjustmentKind;
use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Concerns\RecordsAudit;
use App\Models\Contracts\Translatable;
use App\Observers\ListingCacheObserver;
use App\Observers\PriceVersionObserver;
use Database\Factories\OptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property int $option_group_id
 * @property int|null $source_product_id the made-to-measure product this fabric is sold as (ADR-0834)
 * @property string $value_key
 * @property PriceAdjustmentKind $price_adjustment_kind
 * @property int $price_adjustment_minor
 * @property int $price_adjustment_bp
 * @property LightTransmission|null $light_transmission_key
 * @property string|null $colour_hex
 * @property int $sort_order
 * @property bool $is_active
 * @property ColourFamily|null $colour_family_key
 * @property bool $is_wet_area_suitable
 * @property int|null $min_clearance_mm
 * @property-read Collection<int, Colour> $colours
 * @property-read Product|null $sourceProduct
 */
#[ObservedBy([PriceVersionObserver::class, ListingCacheObserver::class])]
#[Fillable(['option_group_id', 'source_product_id', 'value_key', 'price_adjustment_kind', 'price_adjustment_minor', 'price_adjustment_bp', 'light_transmission_key', 'colour_hex', 'sort_order', 'is_active', 'colour_family_key', 'is_wet_area_suitable', 'min_clearance_mm'])]
final class Option extends Model implements HasMedia, Translatable
{
    use RecordsAudit;

    /** A value shows one swatch and one measuring drawing; the library picker keeps only the newest one. */
    public const int SINGLE_PICTURE = 1;

    public const string AUDIT_LOG = 'content';

    /** @use HasFactory<OptionFactory> */
    use HasFactory;

    use HasStandardMedia;

    /** @use HasTranslations<OptionTranslation> */
    use HasTranslations;

    use IsNeverDeleted;

    public const string SWATCH_COLLECTION = 'swatch';

    public const string MEASURE_DRAWING_COLLECTION = 'measure_drawing';

    public const string SCENE_COLLECTION = 'scenes';

    /** The document that proves a certificate value; without it no badge is shown (T-02). */
    public const string CERTIFICATE_COLLECTION = 'certificate';

    #[\Override]
    protected $table = 'options';

    /**
     * `value_key` is what carts, recipes and order snapshots refer to, so it never changes after creation (schema/catalog.md
     * SCT-04).
     */
    protected static function booted(): void
    {
        self::updating(static function (self $option): void {
            if ($option->isDirty('value_key')) {
                throw new LogicException('An option keeps its value_key for life (SCT-04).');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'price_adjustment_kind' => PriceAdjustmentKind::class,
            'light_transmission_key' => LightTransmission::class,
            'colour_family_key' => ColourFamily::class,
            'is_wet_area_suitable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected function translationModel(): string
    {
        return OptionTranslation::class;
    }

    /**
     * @return BelongsTo<OptionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class, 'option_group_id');
    }

    /**
     * The made-to-measure product this fabric is sold as (ADR-0834); a sample set relates its free fabrics to these products.
     *
     * @return BelongsTo<Product, $this>
     */
    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'source_product_id');
    }

    /**
     * The colours of a fabric value, the main one first (ADR-0753); written only through ColourAssignments.
     *
     * @return BelongsToMany<Colour, $this>
     */
    public function colours(): BelongsToMany
    {
        return $this->belongsToMany(Colour::class, 'option_colours', 'option_id', 'colour_id')->orderByPivot('sort_order')->orderByPivot('id');
    }

    /**
     * The swatch or fabric-card photo of the value: one file, shown instead of the flat colour square (T-2.1.06.a).
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::SWATCH_COLLECTION)->singleFile();
        $this->addMediaCollection(self::MEASURE_DRAWING_COLLECTION)->singleFile();
        $this->addMediaCollection(self::SCENE_COLLECTION);
        $this->addMediaCollection(self::CERTIFICATE_COLLECTION)->singleFile()->acceptsMimeTypes(['application/pdf']);
    }
}
