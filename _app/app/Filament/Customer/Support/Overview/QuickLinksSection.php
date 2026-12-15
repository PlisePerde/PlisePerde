<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

/**
 * The shortcuts as equal tiles: icon over words, two in a row on a phone and four on a wider screen.
 */
final readonly class QuickLinksSection
{
    /**
     * @param  list<array{url: string, icon: string, label: string}>  $links
     */
    public static function make(array $links): Section
    {
        return Section::make(__('account_dashboard.quick.title'))->schema([
            Grid::make(['default' => 2, 'md' => 4])->extraAttributes(['class' => 'account-tiles'])->schema(array_map(
                static fn (array $link, int $index): Actions => Actions::make([
                    Action::make('quick_'.$index)->label($link['label'])->icon('heroicon-o-'.$link['icon'])->url($link['url'])->color('gray')->outlined()->button(),
                ])->fullWidth(),
                $links,
                array_keys($links),
            )),
        ]);
    }
}
