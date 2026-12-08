<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The question and answer of a frequently asked question in one language.
 *
 * @property int $id
 * @property int $faq_id
 * @property string $locale
 * @property string $question
 * @property string $answer
 * @property bool $is_ready
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['faq_id', 'locale', 'question', 'answer', 'is_ready'])]
final class FaqTranslation extends Model
{
    protected function casts(): array
    {
        return ['is_ready' => 'boolean'];
    }
}
