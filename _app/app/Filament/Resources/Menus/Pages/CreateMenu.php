<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Pages;

use App\Enums\MenuLocation;
use App\Exceptions\Menu\MenuException;
use App\Filament\Resources\Menus\MenuResource;
use App\Models\User;
use App\Services\Menu\MenuEditor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class CreateMenu extends CreateRecord
{
    #[\Override]
    protected static string $resource = MenuResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(MenuEditor::class)->save(MenuLocation::from((string) $data['location_key']), (string) $data['locale'], (array) ($data['items'] ?? []), $actor);
        } catch (MenuException $exception) {
            Notification::make()->danger()->title(__('admin.menus.errors.'.$exception->reason, ['position' => $exception->position, 'limit' => $exception->limit]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
