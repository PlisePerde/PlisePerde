<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups;

use App\Filament\Support\SheetImportAction;
use App\Models\CustomerGroup;
use App\Services\Customers\GroupPriceImport;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Many group prices at once, with what will change shown before anything is written (U-04).
 */
final class GroupPriceImportAction
{
    private const int ERRORS_SHOWN = 10;

    public static function make(Closure $group): Action
    {
        return Action::make('importPrices')->label(__('order_ops.group_import.action'))->color('gray')
            ->visible(static fn (): bool => self::may($group()))
            ->schema([
                FileUpload::make('file')->label(__('order_ops.group_import.file'))->helperText(__('order_ops.group_import.help'))->required()->live()->storeFiles(false)->acceptedFileTypes(SheetImportAction::ACCEPTED_TYPES)->maxSize(static fn (): int => intdiv(config()->integer('pricing.import_max_bytes'), 1024)),
                TextEntry::make('preview')->label(__('order_ops.group_import.preview'))->listWithLineBreaks()->placeholder('—')
                    ->state(static fn (Get $get): array => self::preview($group(), $get('file'))),
            ])
            ->action(static function (array $data) use ($group): void {
                $owner = $group();
                abort_unless(self::may($owner), 403);
                $file = Arr::first(Arr::wrap($data['file'] ?? null));

                if (! $file instanceof TemporaryUploadedFile) {
                    return;
                }

                $result = app(GroupPriceImport::class)->apply($owner, $file->getRealPath(), $file->getClientOriginalExtension());

                $result['errors'] === []
                    ? Notification::make()->success()->title(__('order_ops.group_import.done', ['count' => $result['written']]))->send()
                    : Notification::make()->danger()->persistent()->title(__('order_ops.group_import.refused'))->body(implode(' ', self::errorLines($result['errors'])))->send();
            });
    }

    private static function may(CustomerGroup $group): bool
    {
        return (bool) Auth::user()?->can('update', $group);
    }

    /**
     * @return list<string>
     */
    private static function preview(CustomerGroup $group, mixed $state): array
    {
        $file = Arr::first(Arr::wrap($state));

        if (! $file instanceof TemporaryUploadedFile || ! self::may($group)) {
            return [];
        }

        $read = app(GroupPriceImport::class)->read($group, $file->getRealPath(), $file->getClientOriginalExtension());

        return $read['errors'] === []
            ? [(string) __('order_ops.group_import.counts', ['new' => $read['new'], 'changed' => $read['changed'], 'same' => $read['same']])]
            : [(string) __('order_ops.group_import.refused'), ...self::errorLines($read['errors'])];
    }

    /**
     * @param  list<array{line: int, code: string}>  $errors
     * @return list<string>
     */
    private static function errorLines(array $errors): array
    {
        return array_map(static fn (array $error): string => (string) __('order_ops.group_import.line', ['line' => $error['line'], 'problem' => __('order_ops.group_import.problems.'.$error['code'])]), array_slice($errors, 0, self::ERRORS_SHOWN));
    }
}
