<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\Slug;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tells whether a slug belongs to an archived page or post: such an address is gone for good (410), not one that never existed.
 */
final readonly class ArchivedSlugLookup
{
    public function isArchived(string $slug, string $locale): bool
    {
        $archived = PublicationStatus::Archived->value;

        return Slug::query()->where('slug', $slug)->where('locale', $locale)
            ->where(static fn (Builder $query): Builder => $query->whereIn('page_id', Page::query()->select('id')->where('status', $archived))->orWhereIn('post_id', Post::query()->select('id')->where('status', $archived)))
            ->exists();
    }
}
