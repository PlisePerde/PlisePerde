<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\PageEditor;
use Illuminate\Support\Facades\DB;

/**
 * The texts of the pages that were seeded as empty drafts or outlines. A page is published in the same run that fills all its
 * languages, never later: a page an editor takes offline stays offline. Legal commitments stay drafts.
 */
final readonly class PageTexts
{
    private const string SOURCE_LOCALE = 'tr';

    public function __construct(private TextDocuments $documents, private PageEditor $editor) {}

    public function apply(User $actor, TextReport $report, bool $dryRun): void
    {
        /** @var array<string, array<string, list<string>>> $baseline */
        $baseline = $this->documents->load('baseline')['pages'];

        /** @var array<string, array{publish: bool, locales: array<string, array{summary: string, blocks: array<int, mixed>}>}> $files */
        $files = $this->documents->folder('pages');

        // Every address a page text links to exists before the run starts, so the order of the files does not matter.
        foreach ($files as $address => $file) {
            $id = DB::table('slugs')->where('locale', self::SOURCE_LOCALE)->where('slug', $address)->value('page_id');
            $page = $id === null ? null : Page::query()->find($id);

            if (! $page instanceof Page || $page->publish_at !== null) {
                $report->skipped("page {$address}: not found or waiting for its publication time");

                continue;
            }

            try {
                $this->page($page, $address, $file, $baseline[$address] ?? [], $actor, $report, $dryRun);
            } catch (MissingAddress $exception) {
                $report->skipped("page {$address}: {$exception->getMessage()}");
            }
        }
    }

    /**
     * @param  array{publish: bool, locales: array<string, array{summary: string, blocks: array<int, mixed>}>}  $file
     * @param  array<string, list<string>>  $known
     */
    private function page(Page $page, string $address, array $file, array $known, User $actor, TextReport $report, bool $dryRun): void
    {
        $rows = [];
        $written = [];
        $kept = false;

        foreach (DB::table('page_translations')->where('page_id', $page->id)->get() as $row) {
            $locale = (string) $row->locale;
            $text = $file['locales'][$locale] ?? null;

            if ($text === null) {
                continue;
            }

            $current = [(string) $row->summary, json_decode((string) $row->content_blocks, true)['blocks'] ?? []];
            $blocks = $this->documents->blocks($text['blocks'], $locale);

            if (TextFingerprint::of($current) === TextFingerprint::of([$text['summary'], $blocks])) {
                $report->unchanged();
            } elseif (in_array(TextFingerprint::of($current), $known[$locale] ?? [], true)) {
                $rows[$locale] = ['title' => (string) $row->title, 'summary' => $text['summary'], 'blocks' => $blocks, 'is_ready' => true];
                $written[] = "page {$address} [{$locale}]";
            } else {
                $kept = true;
                $report->skipped("page {$address} [{$locale}]: edited in this shop, kept");
            }
        }

        if ($rows === []) {
            return;
        }

        // Reported only once every language has resolved its links, so a page is never reported and then dropped.
        array_map($report->written(...), $written);

        $publish = $file['publish'] && ! $kept && $page->status === PublicationStatus::Draft;

        if ($publish) {
            $report->written("page {$address}: published");
        }

        if (! $dryRun) {
            $this->editor->save($page, ['status' => $publish ? PublicationStatus::Published->value : $page->status->value, 'translations' => $rows], $actor);
        }
    }
}
