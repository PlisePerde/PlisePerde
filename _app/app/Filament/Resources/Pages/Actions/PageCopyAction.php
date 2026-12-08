<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Actions;

use App\Exceptions\Content\PageException;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\PageCopy;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * "Duplicate as draft" on the page list (BU-05).
 */
final class PageCopyAction
{
    public static function make(): Action
    {
        return Action::make('duplicatePage')->label(__('order_ops.content.duplicate'))->color('gray')->requiresConfirmation()->modalDescription(__('order_ops.content.duplicate_help'))
            ->visible(static fn (): bool => PageResource::canCreate())
            ->action(static function (Page $record, Action $action): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && PageResource::canCreate(), 403);

                try {
                    $copy = app(PageCopy::class)->draftOf($record, PageResource::stateOf($record), $actor);
                } catch (PageException $exception) {
                    Notification::make()->danger()->title(__('admin.pages.errors.'.$exception->reason, ['locale' => (string) $exception->locale]))->send();
                    $action->halt();

                    return;
                }

                $action->redirect(PageResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
