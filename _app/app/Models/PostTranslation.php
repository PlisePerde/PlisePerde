<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The text of a blog post in one language (SCN-01, SCN-02).
 *
 * @property int $id
 * @property int $post_id
 * @property string $locale
 * @property string $title
 * @property string|null $category_label
 * @property string|null $excerpt
 * @property array<string, mixed> $content_blocks
 * @property int $content_version
 * @property int|null $reading_minutes
 * @property bool $is_ready
 * @property Carbon|null $source_changed_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $ai_drafted_at
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['post_id', 'locale', 'title', 'excerpt', 'category_label', 'content_blocks', 'content_version', 'reading_minutes', 'is_ready', 'source_changed_at', 'reviewed_at', 'ai_drafted_at'])]
final class PostTranslation extends Model
{
    protected function casts(): array
    {
        return ['content_blocks' => 'array', 'is_ready' => 'boolean', 'source_changed_at' => 'datetime', 'reviewed_at' => 'datetime', 'ai_drafted_at' => 'datetime'];
    }
}
