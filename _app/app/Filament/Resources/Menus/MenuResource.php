<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ManageMenus;
use App\Filament\Schemas\FormLayout;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Media\MediaPicker;
use App\Services\Menu\MenuRenderer;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Header, top bar, footer and mobile tab menus, one record per location and language, edited together on one screen per language
 * (ManageMenus; docs/06-panels/blueprints/admin-menu.md).
 * The items are saved through MenuEditor, which owns every rule; the form only collects them.
 */
final class MenuResource extends Resource
{
    #[\Override]
    protected static ?string $model = Menu::class;

    #[\Override]
    protected static ?string $slug = 'menu';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('location_key')->label(__('admin.menus.location'))->required()
                    ->options(collect(MenuLocation::cases())->mapWithKeys(static fn (MenuLocation $location): array => [$location->value => (string) __('admin.menus.locations.'.$location->value)])->all())
                    ->disabled(static fn (?Menu $record): bool => $record instanceof Menu)->dehydrated(static fn (?Menu $record): bool => ! $record instanceof Menu)->live(),
                Select::make('locale')->label(__('admin.menus.locale'))->required()
                    ->options(app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [$locale->code => app(TurkishText::class)->upper($locale->code, $locale->code)])->all())
                    ->disabled(static fn (?Menu $record): bool => $record instanceof Menu)->dehydrated(static fn (?Menu $record): bool => ! $record instanceof Menu),
            ]),
            FormLayout::card(__('form_layout.cards.menu_items'), [
                self::itemsRepeater(),
            ]),
        ]);
    }

    /**
     * The rows of one menu. Its fields read `location_key` and `locale` beside the repeater.
     */
    public static function itemsRepeater(): Repeater
    {
        return Repeater::make('items')->label(__('admin.menus.items'))->hiddenLabel()->schema([
            ...self::itemFields(),
            Repeater::make('children')->label(__('admin.menus.children'))->schema(self::itemFields(false))->defaultItems(0)->reorderable()->reorderableWithButtons()->collapsible()->collapsed()->itemLabel(static fn (array $state): ?string => $state['label'] ?? null)
                ->visible(static fn (Get $get): bool => MenuLocation::tryFrom((string) $get('../../location_key'))?->allowsChildren() ?? true),
        ])->defaultItems(0)->reorderable()->reorderableWithButtons()->collapsible()->collapsed()->itemLabel(static fn (array $state): ?string => $state['label'] ?? null)->columnSpanFull();
    }

    /**
     * @return list<Component>
     */
    private static function itemFields(bool $withIcon = true): array
    {
        $fields = [
            TextInput::make('label')->label(__('admin.menus.label'))->required()->maxLength(100),
            Select::make('link_kind')->label(__('admin.menus.kind'))->required()->live()->default(MenuLinkKind::Route->value)
                ->options(collect(MenuLinkKind::cases())->mapWithKeys(static fn (MenuLinkKind $kind): array => [$kind->value => (string) __('admin.menus.kinds.'.$kind->value)])->all()),
            self::target('product_id', MenuLinkKind::Product, 'product_translations', 'name', $withIcon),
            self::target('category_id', MenuLinkKind::Category, 'category_translations', 'name', $withIcon),
            self::target('page_id', MenuLinkKind::Page, 'page_translations', 'title', $withIcon),
            self::target('post_id', MenuLinkKind::Post, 'post_translations', 'title', $withIcon),
            Select::make('route_key')->label(__('admin.menus.route'))->options(collect((array) config('menus.routes'))->mapWithKeys(static fn (string $key): array => [$key => (string) __('admin.menus.routes.'.str_replace('.', '_', $key))])->all())
                ->visible(static fn (Get $get): bool => $get('link_kind') === MenuLinkKind::Route->value)->required(static fn (Get $get): bool => $get('link_kind') === MenuLinkKind::Route->value),
            TextInput::make('url')->label(__('admin.menus.url'))->maxLength(2048)->helperText(__('admin.menus.url_help'))
                ->visible(static fn (Get $get): bool => $get('link_kind') === MenuLinkKind::Url->value)->required(static fn (Get $get): bool => $get('link_kind') === MenuLinkKind::Url->value),
            Toggle::make('opens_new_tab')->label(__('admin.menus.new_tab')),
            Select::make('picture_media_id')->label(__('admin.menus.picture'))->helperText(__('admin.menus.picture_help'))->searchable()
                ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value))
                ->visible(static fn (Get $get): bool => $get($withIcon ? '../../location_key' : '../../../../location_key') === MenuLocation::Header->value),
        ];

        if ($withIcon) {
            $fields[] = Toggle::make('is_wide')->label(__('admin.menus.wide'))->helperText(__('admin.menus.wide_help'))
                ->visible(static fn (Get $get): bool => $get('../../location_key') === MenuLocation::Header->value);
            $fields[] = Select::make('icon_key')->label(__('admin.menus.icon'))->helperText(__('admin.menus.icon_help'))
                ->options(collect((array) config('menus.tab_icons'))->mapWithKeys(static fn (string $icon): array => [$icon => (string) __('menu_icons.'.$icon)])->all())
                ->visible(static fn (Get $get): bool => $get('../../location_key') === MenuLocation::MobileTab->value);
        }

        return $fields;
    }

    /**
     * A searchable target picker for one content kind; options come from the translated title in the default language.
     *
     * @param  literal-string  $titleColumn
     */
    private static function target(string $column, MenuLinkKind $kind, string $translationTable, string $titleColumn, bool $topLevel): Select
    {
        $locale = app(Locales::class)->default()->code;

        // Children sit one repeater deeper than top-level items, so the menu language is two levels further up.
        $menuLocale = $topLevel ? '../../locale' : '../../../../locale';

        return Select::make($column)->label(__('admin.menus.kinds.'.$kind->value))->searchable()->live()
            // An empty label takes the title the target has in the menu's own language (BS-03); a typed one is never replaced.
            ->afterStateUpdated(static function (Get $get, Set $set, mixed $state) use ($translationTable, $column, $titleColumn, $menuLocale): void {
                if (blank($get('label')) && is_numeric($state)) {
                    $title = DB::table($translationTable)->where('locale', (string) $get($menuLocale))->where($column, (int) $state)->value($titleColumn);

                    if (is_string($title) && $title !== '') {
                        $set('label', mb_substr($title, 0, 100));
                    }
                }
            })
            ->hint(static fn (Get $get, mixed $state): ?string => self::hiddenWarning($kind, $state, (string) $get($menuLocale)))
            ->hintColor('warning')
            ->getSearchResultsUsing(static fn (string $search): array => self::searchTitles($translationTable, $column, $titleColumn, $locale, $search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => ($title = DB::table($translationTable)->where('locale', $locale)->where($column, $value)->value($titleColumn)) === null ? null : (string) $title)
            ->visible(static fn (Get $get): bool => $get('link_kind') === $kind->value)->required(static fn (Get $get): bool => $get('link_kind') === $kind->value);
    }

    /**
     * A target that the storefront cannot show in the menu's language is kept, and the editor is told (ICR-13).
     */
    private static function hiddenWarning(MenuLinkKind $kind, mixed $target, string $locale): ?string
    {
        return is_numeric($target) && $locale !== '' && ! app(MenuRenderer::class)->targetIsShown($kind, (int) $target, $locale)
            ? (string) __('menu_checks.hidden_target')
            : null;
    }

    /**
     * Titles of one content kind that contain the search text; `%`, `_` and the escape mark in the text are matched literally.
     *
     * @param  literal-string  $titleColumn  a column name written in code, never user input
     * @return array<int|string, string> key column value => title
     */
    public static function searchTitles(string $translationTable, string $column, string $titleColumn, string $locale, string $search): array
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return DB::table($translationTable)->where('locale', $locale)->whereRaw($titleColumn." like ? escape '!'", [$pattern])->orderBy($titleColumn)->limit(50)->pluck($titleColumn, $column)->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMenus::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.menu');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.menus.title');
    }

    /**
     * The edit form starts from the saved tree: top-level items with their children, in storefront order.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Menu $menu): array
    {
        $items = $menu->items()->get();
        $row = static fn (MenuItem $item): array => [
            'label' => $item->label, 'link_kind' => $item->link_kind->value, 'product_id' => $item->product_id, 'category_id' => $item->category_id,
            'page_id' => $item->page_id, 'post_id' => $item->post_id, 'route_key' => $item->route_key, 'url' => $item->url, 'icon_key' => $item->icon_key, 'opens_new_tab' => $item->opens_new_tab, 'picture_media_id' => $item->picture_media_id, 'is_wide' => $item->is_wide,
        ];

        return [
            'location_key' => $menu->location_key->value,
            'locale' => $menu->locale,
            'items' => $items->whereNull('parent_id')->map(static fn (MenuItem $item): array => $row($item) + ['children' => $items->where('parent_id', $item->id)->map($row)->values()->all()])->values()->all(),
        ];
    }
}
