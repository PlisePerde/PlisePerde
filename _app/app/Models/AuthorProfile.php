<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * A blog author in one language (ICR-17): the short biography and the address word of the author page (ADR-0830); either may be empty.
 *
 * @property int $id
 * @property int $user_id
 * @property string $locale
 * @property string|null $bio
 * @property string|null $slug
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['user_id', 'locale', 'bio', 'slug'])]
final class AuthorProfile extends Model {}
