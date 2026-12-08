<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Exceptions\Content\PageException;
use App\Filament\Support\RevisionHistoryAction;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\Content\Revisions\ContentSnapshot;
use App\Services\Content\Revisions\RevisionRestorer;
use App\Services\Localization\TurkishText;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * The version history of the edit screens of a page and a post; restoring needs the right to update the record and the content
 * as this editor opened it.
 */
trait RestoresContentRevisions
{
    private function revisionHistory(): Action
    {
        return RevisionHistoryAction::make(
            fn (): Page|Post => $this->revisedRecord(),
            fn (): array => app(ContentSnapshot::class)->of($this->revisedRecord()),
            fn (string $revision) => $this->restoreRevision($revision),
            fn (): bool => (bool) Auth::user()?->can('update', $this->revisedRecord()),
            'content_followups.revisions.help_content',
        );
    }

    private function restoreRevision(string $revision): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('update', $this->revisedRecord()), 403);

        try {
            app(RevisionRestorer::class)->restore($this->revisedRecord(), $revision, $actor, $this->seenVersion !== '' ? $this->seenVersion : null);
        } catch (PageException $exception) {
            $locale = (string) $exception->locale;
            Notification::make()->danger()->title(__($this->contentLabelGroup().'.errors.'.$exception->reason, ['locale' => app(TurkishText::class)->upper($locale, $locale)]))->send();

            return;
        }

        $this->getRecord()->refresh()->unsetRelations();
        // The form shows what was restored and remembers it as the version this editor has seen.
        $this->fillForm();
        Notification::make()->success()->title(__('content_followups.revisions.restored'))->send();
    }

    private function revisedRecord(): Page|Post
    {
        $record = $this->getRecord();
        assert($record instanceof Page || $record instanceof Post);

        return $record;
    }
}
