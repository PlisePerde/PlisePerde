<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\AuthorProfile;
use App\Models\User;
use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The public page of an author (AI-29, SD-50): `/yazar/{slug}/` where the author has an address word in the language (ADR-0830), else
 * `/yazar/{public_id}/`, and its language versions. It exists only for a person with at least one published post in that language, so
 * no other account is ever shown.
 */
final readonly class AuthorPages
{
    public function __construct(private StorePages $pages, private GeneralSettings $general, private SeoSettings $seo, private Locales $locales) {}

    /**
     * The public name of an author. The account that carries the store's own name is the team behind the guides, not the store, so its
     * byline and page say so (spec 111): the store's name alone belongs to the home page.
     */
    public function nameOf(User $author, string $locale): string
    {
        return $author->name === $this->general->brand_name ? (string) __('blog.team_byline', ['brand' => $author->name], $locale) : $author->name;
    }

    public function url(User $author, string $locale): string
    {
        return rtrim($this->general->site_url, '/').$this->path($author, $locale);
    }

    /**
     * The address of the author page relative to the site root.
     */
    public function path(User $author, string $locale): string
    {
        return $this->pages->pathWithId('blog.author', $this->keyOf($author, $locale), $locale);
    }

    /**
     * The last segment of the author page: the address word written for the language, else the public id.
     */
    public function keyOf(User $author, string $locale): string
    {
        $slug = AuthorProfile::query()->where('user_id', $author->id)->where('locale', $locale)->value('slug');

        return is_string($slug) && $slug !== '' ? $slug : (string) $author->public_id;
    }

    /**
     * The author an address segment names in the language: an address word of that language, or a public id (the old address, which the
     * page answers with a move to keyOf()).
     */
    public function find(string $key, string $locale): ?User
    {
        $userId = AuthorProfile::query()->where('locale', $locale)->where('slug', $key)->value('user_id');

        if (is_numeric($userId)) {
            return User::query()->find((int) $userId);
        }

        return preg_match('/^[0-9A-Za-z]{26}$/', $key) === 1 ? User::findByPublicId($key) : null;
    }

    /**
     * The link to show next to a byline; null while the author has no published post in the language.
     */
    public function linkFor(?User $author, string $locale): ?string
    {
        return $author instanceof User && $this->hasPosts($author->id, $locale) ? $this->url($author, $locale) : null;
    }

    public function hasPosts(int $authorId, string $locale): bool
    {
        return $this->posts($authorId, $locale)->exists();
    }

    /**
     * @return list<int> ids of authors with at least one published post in the language
     */
    public function authorIds(string $locale): array
    {
        return array_values($this->query($locale)->whereNotNull('p.author_user_id')->distinct()->pluck('p.author_user_id')->map(static fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * @return array<string, string> hreflang => address of the author's page in every indexable language that has posts
     */
    public function alternates(User $author): array
    {
        $alternates = [];
        $byCode = [];

        foreach ($this->locales->active() as $locale) {
            if (in_array($locale->code, $this->seo->indexable_locales, true) && $this->hasPosts($author->id, $locale->code)) {
                $byCode[$locale->code] = $alternates[$locale->language_tag] = $this->url($author, $locale->code);
            }
        }

        if (isset($byCode[$this->seo->x_default_locale])) {
            $alternates['x-default'] = $byCode[$this->seo->x_default_locale];
        }

        return $alternates;
    }

    /**
     * @return list<array{title: string, url: string, date: string|null}>
     */
    public function postsOf(int $authorId, string $locale): array
    {
        return array_values($this->posts($authorId, $locale)->orderByDesc('p.published_at')->get(['t.title', 's.slug', 'p.published_at'])
            ->map(fn (\stdClass $row): array => [
                'title' => (string) $row->title,
                'url' => ($locale === $this->locales->default()->code ? '/' : '/'.$locale.'/').$row->slug.'/',
                'date' => $row->published_at === null ? null : (string) $row->published_at,
            ])->all());
    }

    private function posts(int $authorId, string $locale): Builder
    {
        return $this->query($locale)->where('p.author_user_id', $authorId);
    }

    private function query(string $locale): Builder
    {
        return DB::table('posts as p')
            ->join('post_translations as t', static fn ($join) => $join->on('t.post_id', '=', 'p.id')->where('t.locale', $locale))
            ->join('slugs as s', static fn ($join) => $join->on('s.post_id', '=', 'p.id')->where('s.locale', $locale))
            ->where('p.status', PublicationStatus::Published->value)->where('t.is_ready', true);
    }
}
