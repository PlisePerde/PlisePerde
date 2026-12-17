<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus;

use App\Enums\MenuLocation;
use App\Filament\Pages\Settings\AppearanceSettingsPage;
use App\Filament\Pages\Settings\ContactSettingsPage;
use App\Filament\Pages\Settings\GeneralSettingsPage;
use App\Filament\Pages\Settings\IntegrationSettingsPage;
use App\Models\Menu;
use App\Services\Menu\MenuRenderer;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The areas of the shop that carry links, from top to bottom, as the tabs of the menu screen (spec 068).
 */
final class MenuScreenAreas
{
    public static function tabs(): Tabs
    {
        return Tabs::make('areas')->persistTabInQueryString('area')->contained(false)->columnSpanFull()->tabs([
            self::tab('top_bar', [self::place(MenuLocation::TopBar), self::links('social', [IntegrationSettingsPage::class])]),
            self::tab('header', [self::links('header', [GeneralSettingsPage::class, ContactSettingsPage::class, IntegrationSettingsPage::class, AppearanceSettingsPage::class])]),
            self::tab('main', [self::place(MenuLocation::Header)]),
            self::tab('footer', [self::place(MenuLocation::FooterPrimary), self::place(MenuLocation::FooterSecondary), self::links('footer', [GeneralSettingsPage::class, ContactSettingsPage::class, AppearanceSettingsPage::class])]),
            self::tab('mobile', [self::place(MenuLocation::MobileTab)]),
        ]);
    }

    /**
     * @param  list<Component>  $components
     */
    private static function tab(string $key, array $components): Tab
    {
        return Tab::make(__('admin.menus.areas.'.$key))->schema($components);
    }

    /**
     * One menu: its place and language travel with its rows, which read them.
     */
    private static function place(MenuLocation $location): Section
    {
        return Section::make($location->getLabel())->description(__('admin.menus.help.'.$location->value))
            ->headerActions([
                Action::make('hidden_'.$location->value)->link()->color('warning')->disabled()
                    ->label(static fn (Get $get): string => __('menu_checks.hidden_column').': '.self::hidden($location, (string) $get($location->value.'.locale')))
                    ->visible(static fn (Get $get): bool => self::hidden($location, (string) $get($location->value.'.locale')) > 0),
            ])
            ->schema([
                Group::make([Hidden::make('location_key'), Hidden::make('locale'), MenuResource::itemsRepeater()])->statePath($location->value),
            ]);
    }

    private static function hidden(MenuLocation $location, string $locale): int
    {
        $menu = Menu::query()->where('location_key', $location->value)->where('locale', $locale)->first();

        return $menu instanceof Menu ? app(MenuRenderer::class)->hiddenCount($menu) : 0;
    }

    /**
     * The parts of an area that are settings, each with the way to its screen.
     *
     * @param  list<class-string<GeneralSettingsPage|ContactSettingsPage|IntegrationSettingsPage|AppearanceSettingsPage>>  $screens
     */
    private static function links(string $key, array $screens): Section
    {
        return Section::make(__('admin.menus.settings.'.$key))->description(__('admin.menus.settings.'.$key.'_help'))
            ->footerActions(array_map(static fn (string $screen): Action => Action::make('open_'.$key.'_'.class_basename($screen))
                ->label($screen::getNavigationLabel())->color('gray')
                ->visible(static fn (): bool => $screen::canAccess())
                ->url(static fn (): string => $screen::getUrl(), shouldOpenInNewTab: true), $screens));
    }
}
