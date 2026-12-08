<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ColourFamily;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Concerns\RecordsAudit;
use App\Models\Contracts\Translatable;
use App\Observers\ListingCacheObserver;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * One colour of the shop's dictionary: its name per language, the swatch value and the family it is filtered by (ADR-0753).
 *
 * @property int $id
 * @property string $public_id
 * @property string $code_key
 * @property string $colour_hex
 * @property ColourFamily $family_key
 * @property int $sort_order
 * @property bool $is_active
 */
#[ObservedBy([ListingCacheObserver::class, PageCacheObserver::class])]
#[Fillable(['code_key', 'colour_hex', 'family_key', 'sort_order', 'is_active'])]
final class Colour extends Model implements Translatable
{
    use HasPublicId;

    /** @use HasTranslations<ColourTranslation> */
    use HasTranslations;

    use IsNeverDeleted;
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    protected function casts(): array
    {
        return ['family_key' => ColourFamily::class, 'is_active' => 'boolean'];
    }

    protected function translationModel(): string
    {
        return ColourTranslation::class;
    }
}
