<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The text of a page in one language: title, summary and the block document (SCN-01, SCN-02).
 *
 * @property int $id
 * @property int $page_id
 * @property string $locale
 * @property string $title
 * @property string|null $summary
 * @property array<string, mixed> $content_blocks
 * @property int $content_version
 * @property bool $is_ready
 * @property Carbon|null $source_changed_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $ai_drafted_at
 * @property Carbon|null $updated_at
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['page_id', 'locale', 'title', 'summary', 'content_blocks', 'content_version', 'is_ready', 'source_changed_at', 'reviewed_at', 'ai_drafted_at'])]
final class PageTranslation extends Model
{
    protected function casts(): array
    {
        return ['content_blocks' => 'array', 'is_ready' => 'boolean', 'source_changed_at' => 'datetime', 'reviewed_at' => 'datetime', 'ai_drafted_at' => 'datetime'];
    }
}
