<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Pages;

use App\Enums\MenuLocation;
use App\Exceptions\Menu\MenuException;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Menus\MenuScreenAreas;
use App\Models\Menu;
use App\Models\User;
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\Locales;
use App\Services\Menu\MenuEditor;
use App\Services\Menu\MenuFingerprint;
use App\Services\Menu\MenuScreenSaver;
use App\Services\Menu\MenuStartingItems;
use App\Services\Routing\ContentUrl;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Every menu of one language on one screen: top bar, header, main menu, footer and phone tabs (spec 068). Each place is still
 * its own record and is saved through MenuEditor; a place nobody changed is not written.
 *
 * @property-read Schema $form
 */
final class ManageMenus extends Page
{
    use HasUnsavedDataChangesAlert;

    #[\Override]
    protected static string $resource = MenuResource::class;

    #[\Override]
    protected string $view = 'filament.pages.form-page';

    #[Locked]
    #[Url(as: 'lang')]
    public string $language = '';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, string> place => stored tree as this editor opened it; empty without a stored menu */
    #[Locked]
    public array $seen = [];

    /** @var array<string, string> place => fingerprint of the rows this editor opened */
    #[Locked]
    public array $opened = [];

    public function mount(): void
    {
        abort_unless(MenuResource::canViewAny(), 403);

        if (! in_array($this->language, app(Locales::class)->codes(), true)) {
            $this->language = (string) app(Locales::class)->default()->code;
        }

        $this->load();
    }

    public function getTitle(): string
    {
        return __('admin.menus.title');
    }

    public function getSubheading(): string
    {
        return __('admin.menus.screen_help');
    }

    /**
     * The languages as tabs above the page.
     *
     * @return list<NavigationItem>
     */
    #[Unexposed]
    public function getSubNavigation(): array
    {
        return array_values(app(Locales::class)->active()->map(fn ($locale): NavigationItem => NavigationItem::make(LanguageLabel::of((string) $locale->code, app()->getLocale()))
            ->url(MenuResource::getUrl('index', ['lang' => $locale->code]))
            ->isActiveWhen(fn (): bool => $this->language === $locale->code))->all());
    }

    #[Unexposed]
    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([MenuScreenAreas::tabs()])->statePath('data');
    }

    public function save(): void
    {
        $actor = $this->actor();
        $state = (array) $this->form->getState();
        $changed = [];

        foreach (MenuLocation::cases() as $place) {
            $items = array_values((array) ($state[$place->value]['items'] ?? []));

            if (app(MenuFingerprint::class)->of($items) !== ($this->opened[$place->value] ?? '')) {
                $changed[$place->value] = $items;
            }
        }

        $failed = null;

        try {
            app(MenuScreenSaver::class)->save($this->language, $changed, $this->seen, $actor, $failed);
        } catch (MenuException $exception) {
            Notification::make()->danger()->title($failed?->getLabel())->body(__('admin.menus.errors.'.$exception->reason, ['position' => $exception->position, 'limit' => $exception->limit]))->send();

            return;
        }

        $this->load();
        Notification::make()->success()->title(__('admin.menus.saved'))->send();
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label(__('admin.menus.save'))->authorize(static fn (): bool => self::mayWrite())->action(fn () => $this->save()),
            $this->copyLanguage(),
            Action::make('viewOnSite')->label(__('order_ops.content.view_on_site'))->color('gray')->url(fn (): string => app(ContentUrl::class)->home($this->language), shouldOpenInNewTab: true),
        ];
    }

    /**
     * The saved menus of another language as the starting point of this one. Only the form changes; nothing is stored before
     * "Save", and the labels are translated here.
     */
    private function copyLanguage(): Action
    {
        return Action::make('copyLanguage')->label(__('admin.menus.copy'))->color('gray')
            ->authorize(static fn (): bool => self::mayWrite())
            ->modalDescription(__('admin.menus.copy_help'))
            ->schema([
                Select::make('from')->label(__('admin.menus.copy_from'))->required()
                    ->options(fn (): array => app(Locales::class)->active()->where('code', '!=', $this->language)->mapWithKeys(static fn ($locale): array => [(string) $locale->code => LanguageLabel::of((string) $locale->code, app()->getLocale())])->all()),
            ])
            ->action(function (array $data): void {
                abort_unless(self::mayWrite(), 403);
                abort_unless($data['from'] !== $this->language && in_array($data['from'], app(Locales::class)->codes(), true), 422);

                foreach (Menu::query()->where('locale', $data['from'])->get() as $menu) {
                    $place = $menu->location_key->value;
                    $this->data[$place]['items'] = self::keyed(MenuResource::stateOf($menu)['items']);
                }

                Notification::make()->success()->title(__('admin.menus.copied'))->send();
            });
    }

    private function load(): void
    {
        $state = [];
        $this->seen = $this->opened = [];

        foreach (MenuLocation::cases() as $place) {
            $menu = $this->stored($place);
            $items = $menu instanceof Menu ? MenuResource::stateOf($menu)['items'] : $this->starting($place);
            $this->seen[$place->value] = $menu instanceof Menu ? app(MenuEditor::class)->version($menu) : '';
            $this->opened[$place->value] = app(MenuFingerprint::class)->of($items);
            $state[$place->value] = ['location_key' => $place->value, 'locale' => $this->language, 'items' => $items];
        }

        $this->form->fill($state);
        $this->rememberData();
    }

    /**
     * The built-in footer shows only while both footer groups are empty.
     *
     * @return list<array<string, mixed>>
     */
    private function starting(MenuLocation $place): array
    {
        if ($place->isFooter() && Menu::query()->where('locale', $this->language)->whereIn('location_key', [MenuLocation::FooterPrimary->value, MenuLocation::FooterSecondary->value])->whereHas('items')->exists()) {
            return [];
        }

        return app(MenuStartingItems::class)->for($place, $this->language);
    }

    private function stored(MenuLocation $place): ?Menu
    {
        return Menu::query()->where('location_key', $place->value)->where('locale', $this->language)->first();
    }

    /**
     * The repeaters key their rows by an id, as the form does for the ones it adds itself.
     *
     * @param  array<array-key, array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    private static function keyed(array $items): array
    {
        $keyed = [];

        foreach ($items as $item) {
            if (is_array($item['children'] ?? null)) {
                $item['children'] = self::keyed($item['children']);
            }

            $keyed[(string) Str::uuid()] = $item;
        }

        return $keyed;
    }

    private static function mayWrite(): bool
    {
        return (bool) Auth::user()?->can('create', Menu::class);
    }

    private function actor(): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && MenuResource::canViewAny(), 403);

        return $actor;
    }
}
