<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Slug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Who already holds an address: a reserved name, another content record, or a redirect that still sends visitors elsewhere
 * (URL-23, URL-33, routing.md §2.3). The message names the holder's type and title, so an editor knows what to change.
 */
final readonly class SlugConflicts
{
    public function __construct(private ReservedNames $reserved, private ContentUrl $urls) {}

    public function isReserved(string $slug, ?Model $target): bool
    {
        return $target instanceof Page ? $this->reserved->isReservedForPage($slug) : $this->reserved->isReserved($slug);
    }

    /**
     * The other record that holds `$slug` in `$locale`.
     */
    public function holder(string $slug, string $locale, ?Slug $own): ?Slug
    {
        return Slug::query()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($own instanceof Slug, static fn (Builder $query) => $query->whereKeyNot($own?->getKey()))
            ->first();
    }

    /**
     * A redirect from this address that does not lead to `$own`. An old address is never given to other content, which would
     * silently break its 301 (URL-33); deleting the redirect on purpose frees it. A record may always take back its own old address.
     */
    public function redirectFrom(string $slug, string $locale, ?Slug $own): ?Redirect
    {
        $redirect = Redirect::query()
            ->where('source_path', $this->urls->path($slug, $locale))
            ->where(static fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();

        if (! $redirect instanceof Redirect) {
            return null;
        }

        return $own instanceof Slug && $redirect->target_path === $this->urls->path($own->slug, $locale) ? null : $redirect;
    }

    /**
     * Why `$slug` cannot be given to `$target`, in the panel's language; null when it is free.
     */
    public function describe(string $slug, string $locale, ?Model $target, ?Slug $own): ?string
    {
        if ($this->isReserved($slug, $target)) {
            return (string) __('admin_urls.slug.reserved', ['slug' => $slug]);
        }

        $holder = $this->holder($slug, $locale, $own);

        if ($holder instanceof Slug) {
            [$type, $name] = $this->identify($holder, $locale);

            return (string) __('admin_urls.slug.taken', ['slug' => $slug, 'type' => $type, 'name' => $name]);
        }

        $redirect = $this->redirectFrom($slug, $locale, $own);

        return $redirect instanceof Redirect
            ? (string) __('admin_urls.slug.redirected', ['slug' => $slug, 'target' => $redirect->target_path ?? '410'])
            : null;
    }

    /**
     * @return array{string, string} the type label and the title of the record a slug row belongs to
     */
    public function identify(Slug $row, string $locale): array
    {
        [$model, $id, $field] = match (true) {
            $row->product_id !== null => [Product::class, $row->product_id, 'name'],
            $row->category_id !== null => [Category::class, $row->category_id, 'name'],
            $row->page_id !== null => [Page::class, $row->page_id, 'title'],
            $row->post_id !== null => [Post::class, $row->post_id, 'title'],
            default => [null, null, null],
        };

        if ($model === null || $field === null) {
            $kind = $row->short_link_target !== null ? 'short_link' : 'system';

            return [(string) __('admin_urls.types.'.$kind), $row->slug];
        }

        $record = $model::query()->find($id);
        $title = $record instanceof Product || $record instanceof Category
            ? $record->translated($field, $locale)
            : $record?->translation($locale)?->getAttribute($field);

        return [(string) __('admin_urls.types.'.Str::snake(class_basename($model))), is_string($title) && $title !== '' ? $title : $row->slug];
    }
}
