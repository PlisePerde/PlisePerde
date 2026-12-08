<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Models\Post;
use App\Models\User;
use App\Services\Content\PostEditor;
use App\Services\Seo\SeoMetadataStore;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\DB;

/**
 * The full translations of the blog posts and the repair of their dead links, written through the post editor and the SEO
 * store the panel uses.
 */
final readonly class PostTexts
{
    private const string SOURCE_LOCALE = 'tr';

    public function __construct(private TextDocuments $documents, private PostEditor $editor, private SeoMetadataStore $seo, private SeoRows $rows) {}

    public function apply(User $actor, TextReport $report, bool $dryRun): void
    {
        /** @var array<string, array<string, array<string, list<string>>>> $baseline */
        $baseline = $this->documents->load('baseline')['posts'];
        /** @var array{links: list<array{post: string, from: string, page: string}>} $extras */
        $extras = $this->documents->load('extras');
        $files = $this->documents->folder('posts');
        $addresses = array_unique([...array_keys($files), ...array_column($extras['links'], 'post')]);

        foreach ($addresses as $address) {
            $id = DB::table('slugs')->where('locale', self::SOURCE_LOCALE)->where('slug', $address)->value('post_id');
            $post = $id === null ? null : Post::query()->find($id);

            if (! $post instanceof Post || $post->publish_at !== null) {
                $report->skipped("post {$address}: not found or waiting for its publication time");

                continue;
            }

            /** @var array<string, array{blocks: array<int, mixed>, faq: list<array{0: string, 1: string}>}> $texts */
            $texts = $files[$address] ?? [];
            $links = array_values(array_filter($extras['links'], static fn (array $link): bool => $link['post'] === $address));
            try {
                $this->body($post, $address, $texts, $baseline[$address] ?? [], $links, $actor, $report, $dryRun);
                $this->questions($post, $address, $texts, $baseline[$address] ?? [], $report, $dryRun);
            } catch (MissingAddress $exception) {
                $report->skipped("post {$address}: {$exception->getMessage()}");
            }
        }
    }

    /**
     * @param  array<string, array{blocks: array<int, mixed>}>  $texts
     * @param  array<string, array<string, list<string>>>  $known
     * @param  list<array{post: string, from: string, page: string}>  $links
     */
    private function body(Post $post, string $address, array $texts, array $known, array $links, User $actor, TextReport $report, bool $dryRun): void
    {
        $rows = [];

        foreach (DB::table('post_translations')->where('post_id', $post->id)->get() as $row) {
            $locale = (string) $row->locale;
            /** @var list<array<string, mixed>> $current */
            $current = json_decode((string) $row->content_blocks, true)['blocks'] ?? [];
            $next = null;

            if (isset($texts[$locale])) {
                $target = $this->documents->blocks($texts[$locale]['blocks'], $locale);

                if (TextFingerprint::of($current) === TextFingerprint::of($target)) {
                    $report->unchanged();
                } elseif (in_array(TextFingerprint::of($current), $known[$locale]['blocks'] ?? [], true)) {
                    $next = $target;
                } else {
                    $report->skipped("post {$address} [{$locale}] body: edited in this shop, kept");
                }
            }

            foreach ($links as $link) {
                $encoded = json_encode($next ?? $current, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $dead = 'href=\"'.$link['from'].'\"';

                if (str_contains($encoded, $dead)) {
                    /** @var list<array<string, mixed>> $next */
                    $next = json_decode(str_replace($dead, 'href=\"'.$this->documents->address('page', $link['page'], $locale).'\"', $encoded), true, 512, JSON_THROW_ON_ERROR);
                }
            }

            if ($next !== null) {
                $rows[$locale] = ['title' => (string) $row->title, 'excerpt' => $row->excerpt, 'is_ready' => (bool) $row->is_ready, 'blocks' => $next];
                $report->written("post {$address} [{$locale}] body");
            }
        }

        if ($rows !== [] && ! $dryRun) {
            $this->editor->save($post, ['status' => $post->status->value, 'is_cornerstone' => $post->is_cornerstone, 'translations' => $rows], $actor);
        }
    }

    /**
     * @param  array<string, array{faq: list<array{0: string, 1: string}>}>  $texts
     * @param  array<string, array<string, list<string>>>  $known
     */
    private function questions(Post $post, string $address, array $texts, array $known, TextReport $report, bool $dryRun): void
    {
        $rows = $this->rows->of('post_id', $post->id);
        $changed = false;

        foreach ($texts as $locale => $text) {
            $target = array_map(static fn (array $pair): array => ['question' => $pair[0], 'answer' => $pair[1]], $text['faq']);
            $current = $rows[$locale]['faq'] ?? null;

            if (TextFingerprint::of($current) === TextFingerprint::of($target)) {
                $report->unchanged();
            } elseif ($current === null || in_array(TextFingerprint::of($current), $known[$locale]['faq'] ?? [], true)) {
                $rows[$locale] = ['faq' => $target] + ($rows[$locale] ?? SeoMetadataStore::DEFAULTS);
                $changed = true;
                $report->written("post {$address} [{$locale}] questions");
            } else {
                $report->skipped("post {$address} [{$locale}] questions: edited in this shop, kept");
            }
        }

        if ($changed && ! $dryRun) {
            $this->seo->save(SeoTarget::of($post), $rows);
        }
    }
}
