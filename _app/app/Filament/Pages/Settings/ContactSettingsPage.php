<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\User;
use App\Services\Seo\BusinessProfile\BusinessProfileReminder;
use App\Services\Services\OutsideHoursAppointments;
use App\Services\Services\ShopHours;
use App\Settings\ContactSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

final class ContactSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'contact-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static function group(): string
    {
        return 'contact';
    }

    /**
     * Booked visits outside the new opening hours are kept; the admin sees which ones they are.
     */
    #[\Override]
    protected function afterSaved(): void
    {
        app()->forgetInstance(ContactSettings::class);
        app()->forgetInstance(ShopHours::class);
        app()->forgetInstance(OutsideHoursAppointments::class);
        $codes = app(OutsideHoursAppointments::class)->codes();

        if ($codes === []) {
            return;
        }

        Notification::make()->warning()->persistent()
            ->title(__('admin_visits.hours_affected_title', ['count' => count($codes)]))
            ->body(__('admin_visits.hours_affected_body', ['codes' => implode(', ', $codes)]))
            ->actions([Action::make('appointments')->label(__('admin_visits.affected_open'))->url(AppointmentResource::getUrl('index'))])
            ->send();
    }

    /**
     * Besides saving, the editor marks here that the Google Business Profile carries the current details (AI-26).
     *
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            Action::make('confirmBusinessProfile')
                ->label(__('admin.business_profile.confirm'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('gray')
                ->visible(static fn (): bool => app(BusinessProfileReminder::class)->isPending())
                ->authorize(static fn (): bool => self::canAccess())
                ->requiresConfirmation()
                ->modalDescription(__('admin.business_profile.confirm_description'))
                ->action(static function (): void {
                    $user = Auth::user();
                    assert($user instanceof User);
                    app(BusinessProfileReminder::class)->confirm($user);
                    Notification::make()->success()->title(__('admin.business_profile.confirmed'))->send();
                }),
        ];
    }
}
