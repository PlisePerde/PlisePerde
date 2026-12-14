<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Services\Localization\TurkishText;
use App\Services\Routing\ContentUrl;
use App\Settings\GeneralSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Published blog posts that are ready in a language and have an address there, newest first; the blog index and the home page read the same list.
 */
final readonly class PublishedPosts
{
    /** How many cornerstone guides the "start here" block of the blog index shows. */
    public const int START_HERE = 3;

    public function __construct(private ContentUrl $urls, private PostCovers $covers, private TurkishText $text, private GeneralSettings $general) {}

    /**
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function latest(string $locale, int $limit): array
    {
        return $this->cards($this->query($locale)->limit($limit)->get($this->columns()), $locale);
    }

    /**
     * The newest published posts of one author, for the author page.
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function byAuthor(int $authorId, string $locale, int $limit): array
    {
        return $this->cards($this->query($locale)->where('p.author_user_id', $authorId)->limit($limit)->get($this->columns()), $locale);
    }

    /**
     * Other posts to read after this one: those that share a category with it first, then the newest, never the post itself (CRW related reading).
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function related(int $postId, string $locale, int $limit): array
    {
        $rows = $this->query($locale)->where('p.id', '<>', $postId)->reorder()
            ->orderByRaw('case when exists (select 1 from blog_category_post x join blog_category_post me on me.blog_category_id = x.blog_category_id and me.post_id = ? where x.post_id = p.id) then 0 else 1 end', [$postId])
            ->orderByDesc('p.published_at')->orderByDesc('p.id')->limit($limit);

        return $this->cards($rows->get($this->columns()), $locale);
    }

    /**
     * The label a card carries for the posts of the language: the byline of the shop's team (spec 093).
     */
    public function byline(string $locale): string
    {
        return (string) __('blog.team_byline', ['brand' => $this->general->brand_name], $locale);
    }

    /**
     * Every published post whose title or excerpt holds the search, newest first. Matching ignores case and accents in the
     * language's own way, which the database cannot do for Turkish.
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function matching(string $locale, string $search): array
    {
        $needle = $this->text->fold($search, $locale);
        $rows = $this->query($locale)->get($this->columns())->filter(fn (\stdClass $row): bool => $needle === '' || str_contains($this->text->fold($row->title.' '.$row->excerpt, $locale), $needle));

        return $this->cards($rows, $locale);
    }

    /**
     * The posts of a category (their ids, newest first and cornerstone guides first), for one page of its listing.
     *
     * @param  list<int>  $ids
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function ofIds(array $ids, string $locale, int $page, int $perPage): array
    {
        if ($ids === []) {
            return [];
        }

        $order = array_flip($ids);
        $rows = $this->query($locale)->reorder()->whereIn('p.id', array_slice($ids, ($page - 1) * $perPage, $perPage))->get($this->columns())->sortBy(static fn (\stdClass $row): int => $order[(int) $row->id] ?? PHP_INT_MAX);

        return $this->cards($rows->values(), $locale);
    }

    /**
     * The "start here" guides of the blog index: the newest cornerstone guides of the language.
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function cornerstones(string $locale): array
    {
        return $this->cards($this->query($locale)->reorder()->whereIn('p.id', $this->startHereIds($locale))->orderByDesc('p.published_at')->orderByDesc('p.id')->get($this->columns()), $locale);
    }

    /**
     * The id of the published post an address names in the language, or 0 when it names none.
     */
    public function idOf(string $path, string $locale): int
    {
        $slug = basename(rtrim($path, '/'));

        return (int) DB::table('slugs')->where('locale', $locale)->where('slug', $slug)->value('post_id');
    }

    /**
     * The ids of the guides the "start here" block of the blog index shows; the list below it leaves them out, so no post is drawn twice.
     *
     * @return list<int>
     */
    public function startHereIds(string $locale): array
    {
        return array_values(array_map(intval(...), $this->query($locale)->reorder()->where('p.is_cornerstone', true)->orderByDesc('p.published_at')->orderByDesc('p.id')->limit(self::START_HERE)->pluck('p.id')->all()));
    }

    public function count(string $locale): int
    {
        return $this->query($locale)->count();
    }

    /**
     * How many posts the list of the blog index holds: all of them but the "start here" guides.
     */
    public function listedCount(string $locale): int
    {
        return $this->query($locale)->whereNotIn('p.id', $this->startHereIds($locale))->count();
    }

    /**
     * One page of the blog index list (page numbers start at 1), so every post is reachable however many there are. The guides of
     * the "start here" block are not in it; they stand above the first page, one click from the blog (CRW-24).
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    public function page(string $locale, int $page, int $perPage): array
    {
        return $this->cards($this->query($locale)->reorder()->whereNotIn('p.id', $this->startHereIds($locale))->orderByDesc('p.published_at')->orderByDesc('p.id')->forPage($page, $perPage)->get($this->columns()), $locale);
    }

    private function query(string $locale): Builder
    {
        // One query for the whole list: the post, its ready text in this language and its address in this language.
        return DB::table('posts as p')
            ->join('post_translations as t', static fn (JoinClause $join) => $join->on('t.post_id', '=', 'p.id')->where('t.locale', $locale))
            ->join('slugs as s', static fn (JoinClause $join) => $join->on('s.post_id', '=', 'p.id')->where('s.locale', $locale))
            ->where('p.status', PublicationStatus::Published->value)->where('t.is_ready', true)
            ->orderByDesc('p.published_at')->orderByDesc('p.id');
    }

    /**
     * @return list<string>
     */
    private function columns(): array
    {
        return ['p.id', 't.title', 't.excerpt', 't.reading_minutes', 's.slug', 'p.published_at', 'p.content_updated_at'];
    }

    /**
     * @param  Collection<int, \stdClass>  $rows
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, updated: ?Carbon, minutes: ?int, category: ?string, author: string, image: ?ResponsiveImage}>
     */
    private function cards(Collection $rows, string $locale): array
    {
        $ids = array_values(array_map(intval(...), $rows->pluck('id')->all()));
        $covers = $this->covers->of($ids, $locale);
        $categories = $this->primaryCategories($ids, $locale);
        $byline = $this->byline($locale);

        return array_values($rows->map(fn (\stdClass $row): array => [
            'category' => $categories[(int) $row->id] ?? null, 'author' => $byline, 'image' => $covers[(int) $row->id] ?? null,
            'title' => (string) $row->title, 'excerpt' => $row->excerpt === null ? null : (string) $row->excerpt, 'url' => $this->urls->path((string) $row->slug, $locale),
            'date' => $row->published_at === null ? null : Carbon::parse((string) $row->published_at, 'UTC'), 'updated' => $this->updatedAfter($row), 'minutes' => $row->reading_minutes === null ? null : (int) $row->reading_minutes,
        ])->all());
    }

    /**
     * The date of the last marked change, when it falls on a later day than the publication (a post never changed shows none).
     */
    private function updatedAfter(\stdClass $row): ?Carbon
    {
        if ($row->published_at === null || $row->content_updated_at === null) {
            return null;
        }

        $updated = Carbon::parse((string) $row->content_updated_at, 'UTC');

        return $updated->isAfter(Carbon::parse((string) $row->published_at, 'UTC')->endOfDay()) ? $updated : null;
    }

    /**
     * The name of the primary category of each post, in the language: the title of its published category page, when that page is ready there.
     *
     * @param  list<int>  $postIds
     * @return array<int, string> post id => category name
     */
    private function primaryCategories(array $postIds, string $locale): array
    {
        if ($postIds === []) {
            return [];
        }

        return DB::table('blog_category_post as bcp')
            ->join('blog_categories as bc', 'bc.id', '=', 'bcp.blog_category_id')
            ->join('pages as pg', static fn (JoinClause $join) => $join->on('pg.id', '=', 'bc.page_id')->where('pg.status', PublicationStatus::Published->value))
            ->join('page_translations as pt', static fn (JoinClause $join) => $join->on('pt.page_id', '=', 'pg.id')->where('pt.locale', $locale)->where('pt.is_ready', true))
            ->whereIn('bcp.post_id', $postIds)->where('bcp.is_primary', true)
            ->pluck('pt.title', 'bcp.post_id')->map(static fn (mixed $title): string => (string) $title)->all();
    }
}
