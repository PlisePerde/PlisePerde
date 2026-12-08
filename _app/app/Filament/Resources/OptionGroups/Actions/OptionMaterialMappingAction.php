<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\Actions;

use App\Enums\RecipeMaterialRole;
use App\Filament\Schemas\EnumOptions;
use App\Models\Material;
use App\Models\Option;
use App\Models\User;
use App\Services\Production\OptionMaterialMappings;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Binds an option value to the materials the recipes take for it (URT-02, URT-03,
 * docs/06-panels/blueprints/admin-inventory-production-shipping.md). Needs the right to change the option.
 */
final class OptionMaterialMappingAction
{
    public static function make(): Action
    {
        return Action::make('materialMappings')
            ->label(__('admin_operations.mapping.action'))
            ->icon(Heroicon::OutlinedLink)
            ->visible(static fn (Option $record): bool => (bool) Auth::user()?->can('update', $record))
            ->fillForm(static fn (Option $record): array => ['mappings' => app(OptionMaterialMappings::class)->of($record)])
            ->schema([
                Repeater::make('mappings')->label(__('admin_operations.mapping.rows'))->defaultItems(0)->reorderable(false)->columns(2)
                    ->maxItems(count(RecipeMaterialRole::cases()))
                    ->schema([
                        Select::make('material_role')->label(__('admin.recipes.role'))->options(EnumOptions::for(RecipeMaterialRole::class))->required()->distinct(),
                        Select::make('material_id')->label(__('admin_operations.mapping.material'))->required()->searchable()
                            ->options(static fn (): array => Material::query()->where('is_active', true)->orderBy('code_key')->get()->mapWithKeys(static fn (Material $material): array => [$material->id => $material->code_key.' · '.$material->name])->all()),
                    ]),
            ])
            ->action(static function (Option $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                app(OptionMaterialMappings::class)->replace($record, array_values(array_map(
                    static fn (array $row): array => ['material_role' => (string) $row['material_role'], 'material_id' => (int) $row['material_id']],
                    (array) ($data['mappings'] ?? []),
                )));
                Notification::make()->title(__('admin_operations.mapping.saved'))->success()->send();
            });
    }
}
