<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The short biography of a blog author in one language (ICR-17).
 *
 * @property int $id
 * @property int $user_id
 * @property string $locale
 * @property string $bio
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['user_id', 'locale', 'bio'])]
final class AuthorProfile extends Model {}
