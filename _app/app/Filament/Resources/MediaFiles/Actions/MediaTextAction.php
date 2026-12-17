<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Models\Media;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use App\Services\Media\BulkMediaText;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Support\Facades\Auth;

/**
 * The alternative text and title of one file, shown as they are and saved as typed; an emptied language is removed (CB-02).
 */
final class MediaTextAction
{
    private const int LENGTH = 255;

    public static function make(): Action
    {
        return Action::make('editText')
            ->label(__('order_ops.media.edit_text'))
            ->color('gray')
            ->visible(static fn (Media $record): bool => (bool) Auth::user()?->can('update', $record) && $record->getAttribute('trashed_at') === null)
            ->fillForm(static fn (Media $record): array => ['alt' => (array) $record->getCustomProperty('alt'), 'title' => (array) $record->getCustomProperty('title')])
            ->schema(static fn (): array => app(Locales::class)->active()->map(static fn ($locale): Fieldset => Fieldset::make((string) $locale->name)->contained(false)->columns(2)->schema([
                TextInput::make('alt.'.$locale->code)->label(__('media_library.alt'))->maxLength(self::LENGTH),
                TextInput::make('title.'.$locale->code)->label(__('media_library.title_field'))->maxLength(self::LENGTH),
            ]))->values()->all())
            ->action(static function (Media $record, array $data): void {
                abort_unless((bool) Auth::user()?->can('update', $record), 403);
                app(BulkMediaText::class)->replace($record, (array) ($data['alt'] ?? []), (array) ($data['title'] ?? []));
                app(AuditLogger::class)->record('content', 'media_text_changed', 'Media texts changed', ['file' => $record->file_name], $record, Auth::user());
                Notification::make()->success()->title(__('admin_common.done'))->send();
            });
    }
}
