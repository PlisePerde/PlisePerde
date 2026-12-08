<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\Actions;

use App\Filament\Support\SheetImportAction;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Audit\AuditLogger;
use App\Services\Catalog\OptionImport;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Adding many values from a file and copying one (AG-05).
 */
final class OptionImportActions
{
    /**
     * @param  Closure(): OptionGroup  $group
     */
    public static function import(Closure $group): Action
    {
        return SheetImportAction::make(
            'importOptions',
            (string) __('order_ops.imports.option_help'),
            static fn (): bool => (bool) Auth::user()?->can('update', $group()),
            static fn (string $path, string $extension): array => app(OptionImport::class)->read($group(), $path, $extension),
            static function (string $path, string $extension) use ($group): array {
                $result = app(OptionImport::class)->apply($group(), $path, $extension);

                if ($result['written'] > 0) {
                    app(AuditLogger::class)->record('catalog', 'options_imported', 'Option values imported', ['group' => $group()->getKey(), 'written' => $result['written']], $group(), Auth::user());
                }

                return $result;
            },
        );
    }

    /**
     * @param  Closure(): OptionGroup  $group
     */
    public static function duplicate(Closure $group): Action
    {
        return Action::make('duplicateOption')->label(__('order_ops.imports.duplicate'))->color('gray')->requiresConfirmation()->modalDescription(__('order_ops.imports.duplicate_help'))
            ->visible(static fn (): bool => (bool) Auth::user()?->can('update', $group()))
            ->action(static function (Option $record) use ($group): void {
                abort_unless((bool) Auth::user()?->can('update', $group()), 403);
                $copy = app(OptionImport::class)->duplicate($group(), $record);
                Notification::make()->success()->title(__('order_ops.imports.duplicated', ['code' => $copy->value_key]))->send();
            });
    }
}
