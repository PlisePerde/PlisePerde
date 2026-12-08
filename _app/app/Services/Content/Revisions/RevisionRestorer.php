<?php

declare(strict_types=1);

namespace App\Services\Content\Revisions;

use App\Exceptions\Content\PageException;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\HomeDrafts;
use App\Services\Content\PageEditor;
use App\Services\Content\PostEditor;
use App\Services\Routing\SlugRegistry;

/**
 * Brings the words of a saved version back (BU-03). For a page or post the titles, summaries and blocks of that version are
 * written exactly; the publication state, the ready mark and the address stay as they are now, so restoring never publishes,
 * hides or moves anything by itself. A language that no longer exists comes back as not ready, with its old address. The home
 * page restores into its draft: publishing stays a decision of its own.
 */
final readonly class RevisionRestorer
{
    public function __construct(private ContentRevisions $revisions, private PageEditor $pages, private PostEditor $posts, private HomeDrafts $drafts, private SlugRegistry $slugs, private AuditLogger $audit) {}

    /**
     * @param  string|null  $seen  the content stamp the editor opened; for the home page the draft version
     *
     * @throws PageException
     */
    public function restore(Page|Post $record, string $revisionId, User $actor, ?string $seen = null): void
    {
        $document = $this->revisions->document($record, $revisionId) ?? throw PageException::revisionMissing();

        if ($record instanceof Page && $record->kind === Page::KIND_HOME) {
            $this->drafts->takeOver($document['translations'], $actor, $seen);
        } else {
            $this->restoreText($record, $document['translations'], $actor, $seen);
        }

        $this->audit->record('content', 'revision_restored', 'Content version restored', ['record' => $record->public_id, 'revision' => $revisionId], $record, $actor);
    }

    /**
     * @param  array<string, array<string, mixed>>  $saved
     */
    private function restoreText(Page|Post $record, array $saved, User $actor, ?string $seen): void
    {
        $post = $record instanceof Post;
        $summary = $post ? 'excerpt' : 'summary';
        $translations = [];

        foreach ($saved as $locale => $row) {
            $current = $record->translation($locale);
            $stored = $current instanceof PageTranslation || $current instanceof PostTranslation;
            $translations[$locale] = [
                'title' => $row['title'] ?? '', $summary => $row['summary'] ?? null, 'blocks' => $row['blocks'] ?? [],
                'slug' => $this->slugs->slugOf($record, $locale) ?? (string) ($row['slug'] ?? ''),
                'is_ready' => $stored && $current->is_ready,
            ];
        }

        $data = ['status' => $record->status->value, 'publish_at' => $record->publish_at?->toDateTimeString(), 'translations' => $translations];

        if ($record instanceof Post) {
            $this->posts->save($record, $data + ['published_at' => $record->published_at?->toDateTimeString(), 'is_cornerstone' => $record->is_cornerstone, 'significant_change' => false], $actor, $seen, ContentRevisions::RESTORE);

            return;
        }

        $this->pages->save($record, $data, $actor, $seen, ContentRevisions::RESTORE);
    }
}
