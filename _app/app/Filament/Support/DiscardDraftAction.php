<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use App\Services\Content\DraftContentDiscard;
use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * "Delete" of a page or a post that never went live: it appears only while the draft may go (DraftContentDiscard) and removes the
 * draft with its addresses and a trace in the audit log (TD-105).
 */
final class DiscardDraftAction extends DeleteAction
{
    public static function getDefaultName(): string
    {
        return 'discardDraft';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('admin.content.discard_draft'))
            ->modalHeading(__('admin.content.discard_draft_heading'))
            ->modalDescription(__('admin.content.discard_draft_help'))
            ->visible(static fn (?Model $record): bool => $record instanceof Model && app(DraftContentDiscard::class)->allows($record))
            ->using(static function (Model $record): bool {
                $actor = Auth::user();
                assert($actor instanceof User);
                app(DraftContentDiscard::class)->discard($record, $actor);

                return true;
            });
    }
}
