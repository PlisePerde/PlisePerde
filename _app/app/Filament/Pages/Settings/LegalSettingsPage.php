<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Legal\CommercialInfo;
use App\Settings\LegalSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Legal settings. The cookie consent version only goes up (CP-01); a long delivery limit is confirmed apart (CP-02).
 */
final class LegalSettingsPage extends GroupSettingsPage
{
    private const string CONSENT_VERSION = 'cookie_consent_version';

    #[\Override]
    protected static ?string $slug = 'legal-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public bool $longDeliveryConfirmed = false;

    protected static function group(): string
    {
        return 'legal';
    }

    /**
     * How many required business details are still missing, including those typed on the contact page (CP-03).
     */
    #[\Override]
    public function content(Schema $schema): Schema
    {
        $missing = app(CommercialInfo::class)->problems();

        return $schema->components([
            Callout::make((string) __('order_ops.legal.missing_count', ['count' => count($missing)]))
                ->description(implode(', ', array_map(static fn (string $key): string => (string) __('settings_fields.'.$key), $missing)))
                ->warning()->visible($missing !== [])
                ->footer([Action::make('openContact')->label(__('order_ops.legal.open_contact'))->link()->visible(static fn (): bool => ContactSettingsPage::canAccess())->url(static fn (): string => ContactSettingsPage::getUrl())]),
            $this->settingsForm(),
        ]);
    }

    #[\Override]
    public function save(): void
    {
        if (! $this->longDeliveryConfirmed && $this->setsLongDelivery()) {
            $this->askFirst('confirmLongDelivery');

            return;
        }

        parent::save();
        $this->longDeliveryConfirmed = false;
    }

    public function confirmLongDeliveryAction(): Action
    {
        return Action::make('confirmLongDelivery')
            ->requiresConfirmation()
            ->modalHeading(__('settings_flow.long_delivery_heading'))
            ->modalDescription(fn (): string => (string) __('settings_flow.long_delivery', ['days' => (int) data_get($this->data, 'legal.max_performance_days'), 'usual' => config()->integer('settings_limits.legal.max_performance_days.confirm_above')]))
            ->modalSubmitActionLabel(__('settings_flow.long_delivery_confirm'))
            ->color('warning')
            ->action(function (): void {
                abort_unless(self::canAccess(), 403);
                $this->longDeliveryConfirmed = true;
                $this->save();
            });
    }

    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        $stored = app(LegalSettings::class)->cookie_consent_version;

        return in_array(self::CONSENT_VERSION, $changed, true) && (int) ($submitted[self::CONSENT_VERSION] ?? $stored) < $stored
            ? (string) __('settings_flow.consent_version_down', ['version' => $stored])
            : null;
    }

    private function setsLongDelivery(): bool
    {
        $typed = data_get($this->data, 'legal.max_performance_days');

        return self::canAccess() && is_numeric($typed)
            && (int) $typed > config()->integer('settings_limits.legal.max_performance_days.confirm_above')
            && (int) $typed !== app(LegalSettings::class)->max_performance_days;
    }
}
