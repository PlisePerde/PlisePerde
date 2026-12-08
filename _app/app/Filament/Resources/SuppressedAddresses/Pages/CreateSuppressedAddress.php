<?php

declare(strict_types=1);

namespace App\Filament\Resources\SuppressedAddresses\Pages;

use App\Filament\Resources\SuppressedAddresses\SuppressedAddressResource;
use App\Models\SuppressedAddress;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\ConsentPreferences;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * A manual entry is stored under the shared recipient key, which is what ConsentGate looks up. Adding the same address twice
 * keeps the first entry.
 */
final class CreateSuppressedAddress extends CreateRecord
{
    #[\Override]
    protected static string $resource = SuppressedAddressResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $address = (string) ($this->data['address'] ?? '');
        $key = (string) app(ConsentPreferences::class)->recipientKey((string) $data['channel'], $address);

        $entry = SuppressedAddress::query()->firstOrCreate(['channel' => $data['channel'], 'address_key' => $key], ['reason' => 'manual', 'created_at' => now()]);
        $actor = Auth::user();

        if ($entry->wasRecentlyCreated && $actor instanceof User) {
            // The list has no column for it, so who added the entry and why lives in the audit log.
            app(AuditLogger::class)->record(SuppressedAddress::AUDIT_LOG, 'suppression_added', 'Recipient added to the suppression list', ['why' => (string) ($this->data['why'] ?? '')], $entry, $actor);
        }

        if (! $entry->wasRecentlyCreated) {
            // Nothing new was written, and the screen says so instead of "created" (BK-03).
            Notification::make()->warning()->persistent()->title(__('order_ops.suppression.already', [
                'reason' => trans()->has('admin.suppression.reasons.'.$entry->getAttribute('reason')) ? __('admin.suppression.reasons.'.$entry->getAttribute('reason')) : (string) $entry->getAttribute('reason'),
                'date' => app(ShopClock::class)->panelDateTime(CarbonImmutable::parse((string) $entry->getRawOriginal('created_at'), 'UTC')),
            ]))->send();
        }

        return $entry;
    }

    protected function getCreatedNotification(): ?Notification
    {
        $record = $this->getRecord();

        return $record instanceof SuppressedAddress && ! $record->wasRecentlyCreated ? null : parent::getCreatedNotification();
    }
}
