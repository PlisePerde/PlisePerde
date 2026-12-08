<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Services\Services\UncoveredAppointments;
use App\Services\Settings\ServiceSettingRules;
use App\Settings\ServiceSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class ServiceSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'service-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrench;

    protected static function group(): string
    {
        return 'services';
    }

    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        return app(ServiceSettingRules::class)->refusal($changed, $submitted);
    }

    /**
     * Booked visits outside the new area are kept; the admin sees which ones they are.
     */
    #[\Override]
    protected function afterSaved(): void
    {
        app()->forgetInstance(ServiceSettings::class);
        $codes = app(UncoveredAppointments::class)->codes();

        if ($codes === []) {
            return;
        }

        Notification::make()->warning()->persistent()
            ->title(__('admin_visits.affected_title', ['count' => count($codes)]))
            ->body(__('admin_visits.affected_body', ['codes' => implode(', ', $codes)]))
            ->actions([Action::make('appointments')->label(__('admin_visits.affected_open'))->url(AppointmentResource::getUrl('index'))])
            ->send();
    }
}
