<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\Slug;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a page or a post that was never published (TD-105). A published page keeps its address reserved and old links answer 410,
 * so only a draft that never went live, is no home or legal page and sits in no menu may go: a blank draft left by a slip no longer
 * stays in the list for good. Decision: docs/adr/0702-td-last-wave-panel-messages-and-draft-delete.md.
 */
final class DraftContentDiscard
{
    /** @var array<string, array<int|string, true>> menu-linked record keys per column, read once per request so a list does not ask per row */
    private array $menuLinked = [];

    public function __construct(private readonly AuditLogger $audit) {}

    public function allows(Model $record, bool $fresh = false): bool
    {
        if (! $record instanceof Page && ! $record instanceof Post) {
            return false;
        }

        if ($record->status !== PublicationStatus::Draft || $record->published_at !== null || $record->publish_at !== null) {
            return false;
        }

        if ($record instanceof Page && ($record->kind === Page::KIND_HOME || $record->home_key !== null || $record->getAttribute('legal_document_id') !== null)) {
            return false;
        }

        $column = SeoTarget::of($record)->column;

        if ($fresh) {
            return ! DB::table('menu_items')->where($column, $record->getKey())->exists();
        }

        $this->menuLinked[$column] ??= array_fill_keys(DB::table('menu_items')->whereNotNull($column)->pluck($column)->all(), true);

        return ! isset($this->menuLinked[$column][$record->getKey()]);
    }

    public function discard(Model $record, User $actor): void
    {
        abort_unless($this->allows($record, true), 403);

        $column = SeoTarget::of($record)->column;

        DB::transaction(function () use ($record, $column, $actor): void {
            Slug::query()->where($column, $record->getKey())->get()->each->delete();
            $record->delete();
            unset($this->menuLinked[$column]);
            $this->audit->record('content', 'draft_discarded', 'Never-published draft deleted', ['type' => class_basename($record), 'public_id' => $record->getAttribute('public_id')], null, $actor);
        });
    }
}
