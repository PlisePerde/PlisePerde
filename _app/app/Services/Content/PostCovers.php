<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Models\Media;
use App\Models\Post;
use App\Services\Media\ResponsiveImages;

/**
 * The cover pictures of blog posts, read in one query for a whole list.
 */
final readonly class PostCovers
{
    public function __construct(private ResponsiveImages $images) {}

    /**
     * @param  list<int>  $postIds
     * @param  string|null  $locale  the language whose alt text the picture carries; none leaves it empty
     * @return array<int, ResponsiveImage> post id => cover; posts without one are left out
     */
    public function of(array $postIds, ?string $locale = null): array
    {
        $covers = [];

        foreach ($postIds === [] ? [] : Post::query()->with('media')->whereIn('id', $postIds)->get() as $post) {
            $file = $post->getFirstMedia(Post::COVER_COLLECTION);
            $image = $file === null || $file->getAttribute('trashed_at') !== null ? null : $this->images->for($file);

            if ($image instanceof ResponsiveImage) {
                $alt = $locale === null || ! $file instanceof Media ? null : $file->localizedText('alt', $locale);
                $covers[$post->id] = $alt === null ? $image : new ResponsiveImage($image->url, $image->thumb, $image->srcset, $image->width, $image->height, $alt);
            }
        }

        return $covers;
    }
}
