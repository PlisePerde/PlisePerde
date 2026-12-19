<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The text of a video in one language (spec 110): a video without a title in a language is not shown in it.
 *
 * @property int $id
 * @property int $video_id
 * @property string $locale
 * @property string $title
 * @property string|null $description
 * @property string|null $transcript
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['video_id', 'locale', 'title', 'description', 'transcript'])]
final class VideoTranslation extends Model {}
