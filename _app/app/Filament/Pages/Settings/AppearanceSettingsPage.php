<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class AppearanceSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'appearance-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    public function getSubheading(): ?string
    {
        $on = (bool) ($this->data[self::group()]['announcement_enabled'] ?? false);
        $texts = array_filter((array) ($this->data[self::group()]['announcement_text'] ?? []), static fn (mixed $text): bool => trim((string) $text) !== '');

        if (! $on) {
            return null;
        }

        if ($texts === []) {
            return (string) __('settings_flow.announcement_empty');
        }

        // SET-09: a language without its own text shows no bar; it never borrows the Turkish text.
        $missing = array_diff_key(app(Locales::class)->names(), $texts);

        return $missing === [] ? null : (string) __('settings_flow.announcement_missing', ['languages' => implode(', ', $missing)]);
    }

    /**
     * The saved look is checked on the storefront itself; unsaved values are previewed by the change summary of the save dialog.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            Action::make('viewStorefront')
                ->label(__('settings_flow.view_storefront'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(static fn (): string => route('home'))
                ->openUrlInNewTab(),
        ];
    }

    protected static function group(): string
    {
        return 'appearance';
    }
}
