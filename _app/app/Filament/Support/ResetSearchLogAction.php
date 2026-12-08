<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Pages\SearchAnalytics;
use App\Models\User;
use App\Services\Search\SearchLogReset;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * "Reset search records" of the search analytics page: after a confirmation it empties the records, so the reports and the
 * storefront's popular searches start again. Only a role that may delete on the page sees and can run it.
 */
final class ResetSearchLogAction
{
    public static function make(): Action
    {
        return Action::make('reset')->label(__('admin.search_analytics.reset.label'))->color('danger')->icon('heroicon-o-trash')
            ->visible(static fn (): bool => self::allowed())
            ->requiresConfirmation()
            ->modalHeading(__('admin.search_analytics.reset.heading'))
            ->modalDescription(__('admin.search_analytics.reset.description'))
            ->modalSubmitActionLabel(__('admin.search_analytics.reset.submit'))
            ->action(static function (): void {
                abort_unless(self::allowed(), 403);

                $deleted = app(SearchLogReset::class)->reset();

                Notification::make()->success()->title(__('admin.search_analytics.reset.done', ['count' => $deleted]))->body(__('admin.search_analytics.reset.done_body'))->send();
            });
    }

    private static function allowed(): bool
    {
        $user = Auth::user();

        return SearchAnalytics::canAccess() && $user instanceof User && $user->can('Delete:SearchAnalytics');
    }
}
