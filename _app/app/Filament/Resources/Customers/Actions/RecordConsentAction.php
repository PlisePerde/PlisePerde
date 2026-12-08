<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Actions;

use App\Exceptions\ConsentEvidenceException;
use App\Models\Customer;
use App\Models\User;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\StaffRecordedConsent;
use App\Settings\SecuritySettings;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * "Record a permission with proof" on the customer 360 view (IYS-10, `manage_consent`).
 */
final class RecordConsentAction
{
    private const int NOTE_LENGTH = 500;

    public static function make(): Action
    {
        return Action::make('recordConsent')
            ->label(__('admin_consent.record'))
            ->color('gray')
            ->modalDescription(__('admin_consent.record_help'))
            ->visible(static fn (): bool => self::allowed())
            ->schema([
                Select::make('channel')->label(__('admin_consent.channel'))->required()
                    ->options(static fn (): array => collect(ConsentPreferences::CHANNELS)->mapWithKeys(static fn (string $channel): array => [$channel => (string) __('admin_customer.channels.'.$channel)])->all()),
                FileUpload::make('evidence')->label(__('admin_consent.evidence'))->helperText(__('admin_consent.evidence_hint'))->required()
                    ->disk(StaffRecordedConsent::EVIDENCE_DISK)->directory(StaffRecordedConsent::EVIDENCE_DIRECTORY)->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/png', 'image/jpeg'])
                    ->maxSize(static fn (): int => app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
                Textarea::make('note')->label(__('admin_consent.note'))->required()->maxLength(self::NOTE_LENGTH),
            ])
            ->action(static function (Customer $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::allowed(), 403);

                try {
                    app(StaffRecordedConsent::class)->grant($record, (string) $data['channel'], (string) $data['evidence'], (string) $data['note'], $actor);
                } catch (ConsentEvidenceException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('admin_consent.recorded'))->send();
            });
    }

    private static function allowed(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('manage_consent') && $user->can('view_personal_data');
    }
}
