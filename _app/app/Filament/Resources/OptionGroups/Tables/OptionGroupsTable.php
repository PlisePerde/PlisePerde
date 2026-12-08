<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\Tables;

use App\Models\OptionGroup;
use App\Services\Catalog\CatalogImpact;
use App\Services\Localization\Locales;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class OptionGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.catalog.name'))->state(static fn (OptionGroup $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? $record->code_key))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static fn (Builder $group): Builder => $group->whereLike('code_key', '%'.addcslashes($search, '%_\\').'%')
                        ->orWhereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('name', '%'.addcslashes($search, '%_\\').'%')))),
                TextColumn::make('code_key')->label(__('admin.catalog.code_key')),
                TextColumn::make('options_count')->label(__('admin.catalog.options')),
                TextColumn::make('usage')->label(__('order_ops.catalog.used_by'))->numeric()->state(static fn (OptionGroup $record): int => (int) $record->getAttribute('usage_count')),
                IconColumn::make('is_active')->label(__('admin.catalog.is_active'))->boolean(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['usage_count' => CatalogImpact::groupUsage()]))
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make()]);
    }
}
