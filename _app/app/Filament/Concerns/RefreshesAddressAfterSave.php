<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Livewire\Attributes\Locked;

/**
 * A record whose panel address is its slug (see {@see AddressesRecordsBySlug}) moves to its new address when a save changes the slug,
 * so a reload, the back button and a bookmark keep pointing at the record.
 */
trait RefreshesAddressAfterSave
{
    #[Locked]
    public string $openedAddress = '';

    public function mountRefreshesAddressAfterSave(): void
    {
        $this->openedAddress = $this->currentAddress();
    }

    protected function getRedirectUrl(): ?string
    {
        $address = $this->currentAddress();

        return $address === $this->openedAddress ? null : $address;
    }

    private function currentAddress(): string
    {
        $record = $this->getRecord();
        $record->unsetRelation('panelSlugs');

        return static::getResource()::getUrl('edit', ['record' => $record]);
    }
}
