<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Pages;

use App\Exceptions\Menu\MenuException;
use App\Filament\Resources\Menus\MenuPreviewAction;
use App\Filament\Resources\Menus\MenuResource;
use App\Models\Menu;
use App\Models\User;
use App\Services\Menu\MenuEditor;
use App\Services\Routing\ContentUrl;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

final class EditMenu extends EditRecord
{
    #[\Override]
    protected static string $resource = MenuResource::class;

    /** The stored tree as this editor opened it. */
    #[Locked]
    public string $seenVersion = '';

    protected function afterFill(): void
    {
        $menu = $this->getRecord();
        assert($menu instanceof Menu);
        $this->seenVersion = app(MenuEditor::class)->version($menu);
    }

    protected function getHeaderActions(): array
    {
        return [
            MenuPreviewAction::make(),
            Action::make('viewOnSite')->label(__('order_ops.content.view_on_site'))->color('gray')->url(fn (): string => app(ContentUrl::class)->home(), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $menu = $this->getRecord();
        assert($menu instanceof Menu);

        return MenuResource::stateOf($menu);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Menu);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            $saved = app(MenuEditor::class)->save($record->location_key, $record->locale, (array) ($data['items'] ?? []), $actor, $record, $this->seenVersion);
            $this->seenVersion = app(MenuEditor::class)->version($saved);

            return $saved;
        } catch (MenuException $exception) {
            Notification::make()->danger()->title(__('admin.menus.errors.'.$exception->reason, ['position' => $exception->position, 'limit' => $exception->limit]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
