<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Content\DefaultHomeLayout;
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\Locales;
use App\Services\Store\StoreMenu;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;

/**
 * Adds the default home page sections of one language to the form (A-01): the slider in front, the rest at the end. Nothing is saved or published by it.
 */
final class DefaultHomeSectionsAction
{
    /**
     * @param  Closure(): bool  $allowed
     * @param  Closure(string, list<array<string, mixed>>): void  $append  language code and the blocks to add
     */
    public static function make(Closure $allowed, Closure $append): Action
    {
        return Action::make('addDefaultSections')->label(__('home_content.admin.home_page.sections.add_defaults'))->color('gray')
            ->authorize(static fn (): bool => $allowed())
            ->modalDescription(__('home_slider.admin.defaults_help'))
            ->fillForm(static fn (): array => ['language' => app(Locales::class)->default()->code])
            ->schema([
                Select::make('language')->label(__('home_content.admin.home_page.sections.language'))->required()
                    ->options(static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => LanguageLabel::of((string) $locale->code, app()->getLocale())])->all()),
            ])
            ->action(static function (array $data) use ($allowed, $append): void {
                $language = (string) $data['language'];
                abort_unless($allowed(), 403);
                abort_unless(in_array($language, app(Locales::class)->codes(), true), 422);

                $append($language, DefaultHomeLayout::sections($language, app(StoreMenu::class)->firstCategoryUrl($language)));
                Notification::make()->success()->title(__('home_content.admin.home_page.sections.defaults_added'))->send();
            });
    }
}
