<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $category_id
 * @property string $locale
 * @property string $name
 * @property string|null $description
 * @property string|null $lower_text
 * @property string|null $tile_title
 * @property string|null $header_title
 * @property bool $is_ready
 * @property string|null $description_draft
 * @property Carbon|null $source_changed_at
 * @property Carbon|null $ai_drafted_at
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['category_id', 'locale', 'name', 'description', 'lower_text', 'tile_title', 'header_title', 'is_ready', 'description_draft', 'source_changed_at', 'ai_drafted_at'])]
final class CategoryTranslation extends Model
{
    #[\Override]
    protected $table = 'category_translations';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['is_ready' => 'boolean', 'source_changed_at' => 'datetime', 'ai_drafted_at' => 'datetime'];
    }
}
