<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Services\Localization\TurkishText;
use App\Services\Routing\ContentUrl;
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
    public function __construct(private ContentUrl $urls, private PostCovers $covers, private TurkishText $text) {}

    /**
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, minutes: ?int, category: ?string, image: ?ResponsiveImage}>
     */
    public function latest(string $locale, int $limit): array
    {
        return $this->cards($this->query($locale)->limit($limit)->get($this->columns()), $locale);
    }

    /**
     * The newest published posts of one author, for the author page.
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, minutes: ?int, category: ?string, image: ?ResponsiveImage}>
     */
    public function byAuthor(int $authorId, string $locale, int $limit): array
    {
        return $this->cards($this->query($locale)->where('p.author_user_id', $authorId)->limit($limit)->get($this->columns()), $locale);
    }

    /**
     * Other posts to read after this one: those of the same topic first, then the newest, never the post itself (CRW related reading).
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, minutes: ?int, category: ?string, image: ?ResponsiveImage}>
     */
    public function related(int $postId, ?string $category, string $locale, int $limit): array
    {
        $rows = $this->query($locale)->where('p.id', '<>', $postId)->reorder()
            ->when($category !== null && $category !== '', static fn (Builder $query) => $query->orderByRaw('case when t.category_label = ? then 0 else 1 end', [$category]))
            ->orderByDesc('p.published_at')->orderByDesc('p.id')->limit($limit);

        return $this->cards($rows->get($this->columns()), $locale);
    }

    /**
     * The topics the published posts of a language carry, by their address form.
     *
     * @return array<string, string> slug => label
     */
    public function topics(string $locale): array
    {
        $topics = [];

        foreach ($this->query($locale)->whereNotNull('t.category_label')->reorder('t.category_label')->pluck('t.category_label') as $label) {
            $topics[$this->text->slug((string) $label, $locale)] ??= (string) $label;
        }

        unset($topics['']);

        return $topics;
    }

    /**
     * The topic of another language that the posts of this topic carry there, by its address form; null when they have none.
     */
    public function topicIn(string $topic, string $source, string $target): ?string
    {
        $label = $this->topics($source)[$topic] ?? null;

        if ($label === null) {
            return null;
        }

        $posts = $this->query($source)->where('t.category_label', $label)->pluck('p.id');
        $counterpart = $this->query($target)->whereIn('p.id', $posts)->whereNotNull('t.category_label')->pluck('t.category_label')->countBy()->sortDesc()->keys()->first();

        return $counterpart === null ? null : $this->text->slug((string) $counterpart, $target);
    }

    /**
     * Every published post of a topic, of a search, or of both, newest first. Matching ignores case and accents in the
     * language's own way, which the database cannot do for Turkish.
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, minutes: ?int, category: ?string, image: ?ResponsiveImage}>
     */
    public function matching(string $locale, ?string $topic, string $search): array
    {
        $needle = $this->text->fold($search, $locale);
        $rows = $this->query($locale)->get($this->columns())->filter(fn (\stdClass $row): bool => ($topic === null || $this->text->slug((string) $row->category_label, $locale) === $topic)
            && ($needle === '' || str_contains($this->text->fold($row->title.' '.$row->excerpt, $locale), $needle)));

        return $this->cards($rows, $locale);
    }

    public function count(string $locale): int
    {
        return $this->query($locale)->count();
    }

    /**
     * One page of the blog index (page numbers start at 1), so every post is reachable however many there are. Cornerstone
     * guides come first, so they stay at most two clicks from a main menu that links to the blog (CRW-24).
     *
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, minutes: ?int, category: ?string, image: ?ResponsiveImage}>
     */
    public function page(string $locale, int $page, int $perPage): array
    {
        return $this->cards($this->query($locale)->reorder()->orderByDesc('p.is_cornerstone')->orderByDesc('p.published_at')->orderByDesc('p.id')->forPage($page, $perPage)->get($this->columns()), $locale);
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
        return ['p.id', 't.title', 't.excerpt', 't.reading_minutes', 't.category_label', 's.slug', 'p.published_at'];
    }

    /**
     * @param  Collection<int, \stdClass>  $rows
     * @return list<array{title: string, excerpt: ?string, url: string, date: ?Carbon, minutes: ?int, category: ?string, image: ?ResponsiveImage}>
     */
    private function cards(Collection $rows, string $locale): array
    {
        $covers = $this->covers->of(array_values(array_map(intval(...), $rows->pluck('id')->all())), $locale);

        return array_values($rows->map(fn (\stdClass $row): array => [
            'category' => $row->category_label === null ? null : (string) $row->category_label, 'image' => $covers[(int) $row->id] ?? null,
            'title' => (string) $row->title, 'excerpt' => $row->excerpt === null ? null : (string) $row->excerpt, 'url' => $this->urls->path((string) $row->slug, $locale),
            'date' => $row->published_at === null ? null : Carbon::parse((string) $row->published_at, 'UTC'), 'minutes' => $row->reading_minutes === null ? null : (int) $row->reading_minutes,
        ])->all());
    }
}
