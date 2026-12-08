<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Seo\ContentSignals;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class AiBotSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'ai-bot-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static function group(): string
    {
        return 'ai_bots';
    }

    private const array TRAINING_TYPES = ['training', 'dataset'];

    private const array SEARCH_TYPES = ['search', 'answer'];

    /**
     * Ready-made choices only fill the form; nothing changes on the site until it is saved (CI-02).
     *
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        $may = static fn (): bool => self::canAccess();

        return [
            ...parent::getHeaderActions(),
            Action::make('allowAll')->label(__('order_ops.bots.allow_all'))->color('gray')->visible($may)->action(fn () => $this->fillBots(static fn (string $type): string => 'allow')),
            Action::make('searchOnly')->label(__('order_ops.bots.search_only'))->color('gray')->visible($may)->action(fn () => $this->fillBots(static fn (string $type): ?string => match (true) {
                in_array($type, self::TRAINING_TYPES, true) => 'disallow',
                in_array($type, self::SEARCH_TYPES, true) => 'allow',
                default => null,
            })),
            Action::make('robots')->label(__('order_ops.bots.open_robots'))->color('gray')->url(route('robots'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @param  Closure(string): ?string  $choose  bot type => choice; null leaves the bot as it is
     */
    private function fillBots(Closure $choose): void
    {
        abort_unless(self::canAccess(), 403);

        foreach (config()->array('ai_bots.bots') as $bot) {
            $choice = $choose((string) $bot['type']);

            if ($choice !== null) {
                $this->data[self::group()]['rules'][(string) $bot['name']] = $choice;
            }
        }

        Notification::make()->info()->title(__('order_ops.bots.filled'))->send();
    }

    /**
     * Warns after a stored save when a Content-Signal contradicts the bot switches (AI-24); a refused save shows no warning.
     */
    protected function afterSaved(): void
    {
        $conflicts = app(ContentSignals::class)->conflicts();

        if ($conflicts !== []) {
            Notification::make()->warning()->title(__('seo_extra.signal_conflict', ['signals' => implode(', ', $conflicts)]))->send();
        }
    }
}
