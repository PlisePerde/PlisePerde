<?php

declare(strict_types=1);

namespace App\Services\Content\Revisions;

use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\Database\JsonDocument;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Uid\Ulid;

/**
 * Saved versions of the home page, CMS pages and blog posts (BN-02, BU-03, BV-03): who saved, when, which languages changed,
 * and the whole content. A save that changes nothing adds no version. Only the newest `panel_limits.content.revisions_kept`
 * versions of a record are kept; the older ones are removed with the next save.
 */
final readonly class ContentRevisions
{
    public const string BASELINE = 'baseline';

    public const string SAVE = 'save';

    public const string RESTORE = 'restore';

    public function __construct(private ContentSnapshot $snapshots) {}

    /**
     * Keeps the content as it is before the first save that is recorded, so that save can be undone too.
     */
    public function baseline(Page|Post $record): void
    {
        $snapshot = $this->snapshots->of($record);

        if ($snapshot['translations'] === [] || $this->query($record)->exists()) {
            return;
        }

        $this->insert($record, $snapshot, self::BASELINE, null, array_keys($snapshot['translations']), (string) ($record->getRawOriginal('updated_at') ?? now()->toDateTimeString()));
    }

    public function record(Page|Post $record, string $origin, ?User $actor): void
    {
        $snapshot = $this->snapshots->of($record);
        $previous = $this->query($record)->orderByDesc('id')->first(['content_document', 'content_sha256']);

        if ($previous !== null && $previous->content_sha256 === $this->digest($snapshot)) {
            return;
        }

        $before = $previous === null ? [] : (array) (json_decode((string) $previous->content_document, true)['translations'] ?? []);
        $changed = array_values(array_filter(array_keys($before + $snapshot['translations']), static fn (string $locale): bool => ! JsonDocument::same($before[$locale] ?? null, $snapshot['translations'][$locale] ?? null)));

        $this->insert($record, $snapshot, $origin, $actor, $changed, now()->toDateTimeString());
        $this->prune($record);
    }

    /**
     * @return list<array{id: string, created_at: string, author: string|null, origin: string, locales: list<string>}> newest first
     */
    public function history(Page|Post $record): array
    {
        return array_values($this->query($record)->leftJoin('users', 'users.id', '=', 'content_revisions.author_user_id')->orderByDesc('content_revisions.id')
            ->get(['content_revisions.public_id', 'content_revisions.created_at', 'content_revisions.origin', 'content_revisions.changed_locales', 'users.name'])
            ->map(static fn (object $row): array => [
                'id' => (string) $row->public_id, 'created_at' => (string) $row->created_at, 'author' => $row->name === null ? null : (string) $row->name,
                'origin' => (string) $row->origin, 'locales' => array_values(array_filter(explode(',', (string) $row->changed_locales))),
            ])->all());
    }

    /**
     * One version of this record; another record's version is never found here.
     *
     * @return array{v: int, translations: array<string, array<string, mixed>>}|null
     */
    public function document(Page|Post $record, string $publicId): ?array
    {
        $stored = $this->query($record)->where('public_id', $publicId)->value('content_document');

        if (! is_string($stored)) {
            return null;
        }

        return ContentSnapshot::canonical((array) (json_decode($stored, true, 512, JSON_THROW_ON_ERROR)['translations'] ?? []));
    }

    /**
     * @param  array{v: int, translations: array<string, array<string, mixed>>}  $snapshot
     * @param  list<string>  $changed
     */
    private function insert(Page|Post $record, array $snapshot, string $origin, ?User $actor, array $changed, string $moment): void
    {
        DB::table('content_revisions')->insert([
            'public_id' => (new Ulid)->toBase32(), $this->column($record) => $record->id,
            'content_document' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'content_sha256' => $this->digest($snapshot),
            'changed_locales' => implode(',', $changed), 'origin' => $origin, 'author_user_id' => $actor?->id, 'created_at' => $moment,
        ]);
    }

    /**
     * Taken from the canonical value in memory, never from what the database gives back (DBC-44).
     *
     * @param  array{v: int, translations: array<string, array<string, mixed>>}  $snapshot
     */
    private function digest(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
    }

    private function prune(Page|Post $record): void
    {
        $keep = max(1, config()->integer('panel_limits.content.revisions_kept'));
        $oldest = $this->query($record)->orderByDesc('id')->skip($keep - 1)->take(1)->value('id');

        if ($oldest !== null) {
            $this->query($record)->where('id', '<', (int) $oldest)->delete();
        }
    }

    private function query(Page|Post $record): Builder
    {
        return DB::table('content_revisions')->where('content_revisions.'.$this->column($record), $record->id);
    }

    private function column(Page|Post $record): string
    {
        return $record instanceof Page ? 'page_id' : 'post_id';
    }
}
