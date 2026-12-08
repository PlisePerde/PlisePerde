<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Services\Panel\SavedTableViews;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * "Saved views" on a resource list (M-04): keep the current tab, filters, search and sort under a name, open or remove one.
 * The views are personal; opening one only moves to the same list with its parameters, so the list's own access rules apply.
 */
trait HasSavedViews
{
    protected function savedViewActions(): ActionGroup
    {
        $screen = static::getResource()::getSlug();
        $own = static fn (): array => app(SavedTableViews::class)->names((int) Auth::id(), $screen);
        $allowed = static fn (): bool => Auth::check() && static::getResource()::canViewAny();

        return ActionGroup::make([
            Action::make('saveView')->label(__('saved_views.save'))->visible($allowed)
                ->schema([TextInput::make('name')->label(__('saved_views.name'))->required()->maxLength(80)])
                ->action(function (array $data) use ($screen, $allowed): void {
                    abort_unless($allowed(), 403);
                    $saved = app(SavedTableViews::class)->save((int) Auth::id(), $screen, (string) $data['name'], ['tab' => $this->activeTab, 'filters' => $this->tableFilters, 'search' => $this->tableSearch, 'sort' => $this->tableSort]);
                    $notification = Notification::make()->title(__($saved ? 'saved_views.saved' : 'saved_views.not_saved'));
                    ($saved ? $notification->success() : $notification->warning())->send();
                }),
            Action::make('openView')->label(__('saved_views.open'))->visible(static fn (): bool => $allowed() && $own() !== [])
                ->schema([Select::make('view')->label(__('saved_views.name'))->required()->options($own)])
                ->action(function (array $data) use ($screen, $allowed): void {
                    abort_unless($allowed(), 403);
                    $parameters = app(SavedTableViews::class)->parameters((int) Auth::id(), $screen, (int) $data['view']);
                    abort_if($parameters === null, 404);
                    $this->redirect(static::getResource()::getUrl('index', $parameters));
                }),
            Action::make('deleteView')->label(__('saved_views.delete'))->color('danger')->visible(static fn (): bool => $allowed() && $own() !== [])
                ->schema([Select::make('view')->label(__('saved_views.name'))->required()->options($own)])
                ->action(static function (array $data) use ($screen, $allowed): void {
                    abort_unless($allowed(), 403);
                    app(SavedTableViews::class)->delete((int) Auth::id(), $screen, (int) $data['view']);
                    Notification::make()->success()->title(__('saved_views.deleted'))->send();
                }),
        ])->label(__('saved_views.title'))->button()->color('gray');
    }
}
