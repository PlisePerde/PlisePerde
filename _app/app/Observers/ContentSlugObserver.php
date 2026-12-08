<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Slug;

/**
 * The addresses of a deleted page or post go with it: `slugs.page_id` and `slugs.post_id` are restricting foreign keys.
 * Registered after IndexNowObserver, which reads the address first.
 */
final class ContentSlugObserver
{
    public function deleting(Page|Post $content): void
    {
        Slug::query()->where($content instanceof Page ? 'page_id' : 'post_id', $content->getKey())->get()->each->delete();
    }
}
