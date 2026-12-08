<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus;

use App\Models\Menu;
use App\Services\Menu\MenuRenderer;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Auth;

/**
 * The saved menu as the storefront reads it, with the items it would hide marked (BS-01).
 */
final class MenuPreviewAction
{
    public static function make(): Action
    {
        return Action::make('previewMenu')
            ->label(__('order_ops.content.preview'))
            ->color('gray')
            ->visible(static fn (Menu $record): bool => (bool) Auth::user()?->can('view', $record))
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static fn (Menu $record): array => [
                TextEntry::make('tree')->label(__('order_ops.content.menu_tree'))->listWithLineBreaks()->placeholder(__('order_ops.material.none'))
                    ->state(array_map(static fn (array $item): string => ($item['child'] ? '— ' : '').$item['label'].' · '.($item['url'] ?? __('order_ops.content.hidden_item')), app(MenuRenderer::class)->preview($record))),
            ]);
    }
}
