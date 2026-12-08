<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a service region page adds to its CMS page (spec 080): its place in the region tree, the reference-data row it stands
 * for and the delivery time shown on the page. Whether the region gets a visit from our own teams is never stored: it is read
 * from the service settings every time (ServiceRegionCoverage).
 *
 * @property int $id
 * @property int $page_id
 * @property int|null $parent_page_id
 * @property string $level
 * @property string $place_name
 * @property int|null $province_id
 * @property int|null $district_id
 * @property int $delivery_min_days
 * @property int $delivery_max_days
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_id', 'parent_page_id', 'level', 'place_name', 'province_id', 'district_id', 'delivery_min_days', 'delivery_max_days', 'sort_order'])]
final class ServiceRegion extends Model
{
    /** The whole country: every province is delivered to by cargo. */
    public const string LEVEL_COUNTRY = 'country';

    /** A group of districts inside one province (Istanbul's Anatolian and European sides). */
    public const string LEVEL_AREA = 'area';

    public const string LEVEL_PROVINCE = 'province';

    public const string LEVEL_DISTRICT = 'district';

    /** @var list<string> */
    public const array LEVELS = [self::LEVEL_COUNTRY, self::LEVEL_AREA, self::LEVEL_PROVINCE, self::LEVEL_DISTRICT];

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function parentPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_page_id');
    }

    /**
     * @return BelongsTo<Province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
