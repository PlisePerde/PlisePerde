<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use App\Observers\PageCacheObserver;
use App\Services\Localization\OverriddenTexts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $locale
 * @property string $text_key
 * @property string $value
 * @property Carbon|null $updated_at
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['locale', 'text_key', 'value'])]
final class TextOverride extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    protected static function booted(): void
    {
        $forget = static fn (self $override) => app(OverriddenTexts::class)->forget($override->locale);
        self::saved($forget);
        self::deleted($forget);
    }
}
