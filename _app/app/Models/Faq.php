<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * One frequently asked question with its per-language question and answer (docs/04-database/schema/content.md `faqs`).
 *
 * @property int $id
 * @property string $public_id
 * @property bool $is_active
 * @property int $sort_order
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['is_active', 'sort_order'])]
final class Faq extends Model
{
    use HasPublicId;

    /** @use HasTranslations<FaqTranslation> */
    use HasTranslations;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected function translationModel(): string
    {
        return FaqTranslation::class;
    }
}
