<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Exceptions\Routing\InvalidSlugException;
use App\Exceptions\Routing\ReservedSlugException;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Slug;
use App\Services\Audit\AuditLogger;
use App\Services\Catalog\ProductCategories;
use App\Services\Localization\TurkishText;
use App\Services\Seo\IndexNow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The only writer of the slugs table. A slug never follows its title by itself (YON-09); changing it keeps the old
 * address alive with one 301 (CRW-06). Product and category share one namespace per locale (ADR-0004).
 */
final readonly class SlugRegistry
{
    public function __construct(
        private TurkishText $text,
        private SlugConflicts $conflicts,
        private ContentUrl $urls,
        private RedirectManager $redirects,
        private IndexNow $indexNow,
        private SlugLookup $lookup,
        private AuditLogger $audit,
        private ProductCategories $categories,
    ) {}

    /**
     * Sets the slug of $target in $locale. A null or empty $desired keeps the address the target already has: a slug never follows
     * its title by itself (URL-28). Without one, it is derived from $title and made unique.
     */
    public function assign(Model $target, string $locale, string $title, ?string $desired = null): Slug
    {
        $column = $this->column($target);

        return DB::transaction(function () use ($target, $locale, $title, $desired, $column): Slug {
            $existing = Slug::query()->where($column, $target->getKey())->where('locale', $locale)->first();

            if ($desired !== null && $desired !== '') {
                $slug = $this->text->slug($desired, $locale);

                // A slug the target already holds is not a new claim: a seeded system page keeps its reserved address when an editor saves it again.
                if (! $existing instanceof Slug || $existing->slug !== $slug) {
                    $this->assertAvailable($slug, $locale, $target, $existing);
                }
            } elseif ($existing instanceof Slug) {
                return $existing;
            } else {
                $slug = $this->derive($title, $locale, $target);
            }

            if ($slug === '') {
                throw new InvalidArgumentException('A slug needs at least one letter or digit.');
            }

            if ($existing instanceof Slug && $existing->slug === $slug) {
                return $existing;
            }

            if ($existing instanceof Slug) {
                $oldSlug = $existing->slug;
                $oldPath = $this->urls->path($oldSlug, $locale);
                $existing->update(['slug' => $slug]);
                $this->redirects->forget($this->urls->path($slug, $locale));
                $this->redirects->create($oldPath, $this->urls->path($slug, $locale));
                $this->audit->record('content', 'slug_changed', 'Slug changed', ['locale' => $locale, 'old' => $oldSlug, 'new' => $slug], $target);
                $urls = [$this->urls->absolute($oldSlug, $locale), $this->urls->absolute($slug, $locale)];
                DB::afterCommit(fn () => $this->indexNow->queue($urls));

                return $existing;
            }

            $this->redirects->forget($this->urls->path($slug, $locale));

            $created = new Slug(['locale' => $locale, 'slug' => $slug, 'is_reserved' => false]);
            $created->setAttribute($column, $target->getKey());
            $created->save();
            $urls = [$this->urls->absolute($slug, $locale)];
            DB::afterCommit(fn () => $this->indexNow->queue($urls));

            return $created;
        });
    }

    /**
     * Frees the slug of $target in $locale (its translation was removed). Redirects that led to it are repointed to the product's
     * category or answer 410, so no old link is left pointing at a missing page (routing.md "Sınır Durumları").
     */
    public function release(Model $target, string $locale): void
    {
        DB::transaction(function () use ($target, $locale): void {
            $row = Slug::query()->where($this->column($target), $target->getKey())->where('locale', $locale)->first();

            if (! $row instanceof Slug) {
                return;
            }

            $path = $this->urls->path($row->slug, $locale);
            $replacement = $target instanceof Product ? $this->categories->redirectPath($target, $locale) : null;
            $row->delete();
            $this->redirects->retire($path, $replacement);
        });
    }

    /**
     * Whether $target (null for a record not saved yet) may use $slug in $locale: well formed, free, not reserved, or already its own.
     * The admin forms ask this before saving so a conflict is a field error, not an exception after half a save.
     */
    public function isAvailable(string $slug, string $locale, ?Model $target = null): bool
    {
        return $this->refusal($slug, $locale, $target) === null;
    }

    /**
     * Why $target may not use $slug, as a message for the editor; null when it may.
     */
    public function refusal(string $slug, string $locale, ?Model $target = null): ?string
    {
        $normalized = $this->text->slug($slug, $locale);
        $own = $target instanceof Model && $target->exists
            ? Slug::query()->where($this->column($target), $target->getKey())->where('locale', $locale)->first()
            : null;

        if ($own instanceof Slug && $own->slug === $normalized) {
            return null;
        }

        return SlugFormat::isAllowed($normalized)
            ? $this->conflicts->describe($normalized, $locale, $target, $own)
            : (string) __('admin_urls.slug.format', ['max' => SlugFormat::maxLength()]);
    }

    public function find(string $locale, string $slug): ?Slug
    {
        return $this->lookup->find($locale, $slug);
    }

    public function slugOf(Model $target, string $locale): ?string
    {
        $value = Slug::query()->where($this->column($target), $target->getKey())->where('locale', $locale)->value('slug');

        return is_string($value) ? $value : null;
    }

    private function derive(string $title, string $locale, Model $target): string
    {
        $base = $this->text->slug($title, $locale);

        if ($base === '') {
            return '';
        }

        // A title of digits alone ("2026") or one that reads like an identifier gets the content type in front: no counter
        // would ever make it acceptable (URL-34).
        if (! SlugFormat::isAllowed(substr($base, 0, SlugFormat::maxLength()))) {
            $type = Str::snake(class_basename($target));
            $title = ($locale === 'tr' ? (string) __('admin_urls.types.'.$type, [], 'tr') : $type).' '.$base;
        }

        return $this->text->uniqueSlug(
            $title,
            fn (string $candidate): bool => ! SlugFormat::isAllowed($candidate) || $this->taken($candidate, $locale, $target, null),
            $locale,
            SlugFormat::maxLength(),
        );
    }

    private function assertAvailable(string $slug, string $locale, Model $target, ?Slug $own): void
    {
        if ($this->conflicts->isReserved($slug, $target)) {
            throw ReservedSlugException::for($slug);
        }

        if ($slug !== '' && ! SlugFormat::isAllowed($slug)) {
            throw InvalidSlugException::for($slug);
        }

        if ($this->taken($slug, $locale, $target, $own)) {
            throw new InvalidArgumentException("The slug \"{$slug}\" is already used in {$locale}.");
        }
    }

    private function taken(string $slug, string $locale, Model $target, ?Slug $own): bool
    {
        return $this->conflicts->isReserved($slug, $target)
            || $this->conflicts->holder($slug, $locale, $own) instanceof Slug
            || $this->conflicts->redirectFrom($slug, $locale, $own) instanceof Redirect;
    }

    private function column(Model $target): string
    {
        return match (true) {
            $target instanceof Product => 'product_id',
            $target instanceof Category => 'category_id',
            $target instanceof Page => 'page_id',
            $target instanceof Post => 'post_id',
            default => throw new InvalidArgumentException('Unsupported slug target: '.$target::class),
        };
    }
}
