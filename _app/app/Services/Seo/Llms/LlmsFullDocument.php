<?php

declare(strict_types=1);

namespace App\Services\Seo\Llms;

use App\Models\Post;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Seo\LlmsIndex;
use App\Services\Seo\MarkdownMirror;
use App\Settings\AiBotSettings;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Cache;

/**
 * /llms-full.txt and /{locale}/llms-full.txt (AI-16, ADR-0788): the mirror texts of everything the language's llms.txt lists, the
 * home page first. The size limit applies to each language's file. When the result is larger than `ai_bots.llms_full_max_kilobytes`, whole pages are left out: first the optional
 * (legal) documents, then blog posts starting with the oldest, and only then the last pages of the list. What was left out is kept
 * for the warning on the SEO report.
 */
final readonly class LlmsFullDocument
{
    /** Start of the cache key of what a language's file left out; the language code follows (each language is cut on its own). */
    public const string TRUNCATION_KEY = 'seo:llms-full:truncation:';

    private const string SEPARATOR = "\n---\n\n";

    public function __construct(private AiBotSettings $aiBots, private GeneralSettings $general, private MarkdownMirror $mirror, private LlmsIndex $index) {}

    public function render(string $locale): string
    {
        $limit = max(1, $this->aiBots->llms_full_max_kilobytes) * 1024;
        $title = '# '.$this->general->brand_name."\n";
        $parts = $this->parts($locale);
        $size = strlen($title) + array_sum(array_map(static fn (array $part): int => strlen(self::SEPARATOR.$part['body']), $parts));
        $dropped = ['optional' => 0, 'posts' => 0, 'other' => 0];

        foreach ($this->dropOrder($parts) as [$kind, $index]) {
            if ($size <= $limit) {
                break;
            }

            $size -= strlen(self::SEPARATOR.$parts[$index]['body']);
            unset($parts[$index]);
            $dropped[$kind]++;
        }

        if (array_sum($dropped) > 0) {
            Cache::forever(self::TRUNCATION_KEY.$locale, $dropped);
        } else {
            Cache::forget(self::TRUNCATION_KEY.$locale);
        }

        return $title.implode('', array_map(static fn (array $part): string => self::SEPARATOR.$part['body'], $parts));
    }

    /**
     * What the last builds left out, summed over the languages, or null when everything fitted.
     *
     * @return array{optional: int, posts: int, other: int}|null
     */
    public static function truncation(): ?array
    {
        $total = ['optional' => 0, 'posts' => 0, 'other' => 0];

        foreach (app(Locales::class)->codes() as $code) {
            /** @var array{optional: int, posts: int, other: int}|null $dropped */
            $dropped = Cache::get(self::TRUNCATION_KEY.$code);

            foreach ($dropped ?? [] as $kind => $count) {
                $total[$kind] += $count;
            }
        }

        return array_sum($total) > 0 ? $total : null;
    }

    /**
     * @return array<int, array{body: string, section: string, published: int}>
     */
    private function parts(string $locale): array
    {
        $parts = [];
        $entries = [['slug' => MarkdownMirror::HOME_SLUG, 'section' => 'home']];

        foreach ($this->index->sections($locale) as $section => $listed) {
            $entries = [...$entries, ...array_map(static fn (array $entry): array => ['slug' => $entry['slug'], 'section' => $section], $listed)];
        }

        $published = $this->publishedAt($locale);

        foreach ($entries as $entry) {
            $page = $this->mirror->for($entry['slug'], $locale);

            if ($page !== null) {
                $parts[] = ['body' => $page['body'], 'section' => $entry['section'], 'published' => $published[$entry['slug']] ?? 0];
            }
        }

        return $parts;
    }

    /**
     * The order whole pages are left out in: optional documents (last first), then blog posts oldest first, then the rest from
     * the end of the file.
     *
     * @param  array<int, array{body: string, section: string, published: int}>  $parts
     * @return list<array{string, int}>
     */
    private function dropOrder(array $parts): array
    {
        $optional = array_keys(array_filter($parts, static fn (array $part): bool => $part['section'] === LlmsIndex::OPTIONAL_SECTION));
        $posts = array_filter($parts, static fn (array $part): bool => $part['section'] === LlmsIndex::POSTS_SECTION);
        uasort($posts, static fn (array $a, array $b): int => $a['published'] <=> $b['published']);
        $rest = array_diff(array_keys($parts), $optional, array_keys($posts));

        return [
            ...array_map(static fn (int $index): array => ['optional', $index], array_reverse($optional)),
            ...array_map(static fn (int $index): array => ['posts', $index], array_keys($posts)),
            ...array_map(static fn (int $index): array => ['other', $index], array_reverse(array_values($rest))),
        ];
    }

    /**
     * @return array<string, int> post slug => publication time
     */
    private function publishedAt(string $locale): array
    {
        $dates = Post::query()->pluck('published_at', 'id');

        return Slug::query()->whereNotNull('post_id')->where('locale', $locale)->get(['slug', 'post_id'])
            ->mapWithKeys(static fn (Slug $slug): array => [(string) $slug->slug => (int) ($dates[$slug->getAttribute('post_id')]?->getTimestamp() ?? 0)])->all();
    }
}
