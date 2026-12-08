<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups\Pages;

use App\Filament\Concerns\ManagesTranslations;
use App\Filament\Resources\CustomerGroups\CustomerGroupResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateCustomerGroup extends CreateRecord
{
    use ManagesTranslations {
        mutateFormDataBeforeCreate as private takeCreate;
    }

    #[\Override]
    protected static string $resource = CustomerGroupResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CustomerGroupResource::withDealerKey($this->takeCreate($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return CustomerGroupResource::guardDealerRace(fn (): Model => parent::handleRecordCreation($data));
    }
}
