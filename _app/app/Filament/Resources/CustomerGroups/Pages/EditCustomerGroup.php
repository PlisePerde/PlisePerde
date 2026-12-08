<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups\Pages;

use App\Filament\Concerns\ManagesTranslations;
use App\Filament\Resources\CustomerGroups\CustomerGroupResource;
use App\Filament\Resources\CustomerGroups\SimulatePriceAction;
use App\Models\CustomerGroup;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditCustomerGroup extends EditRecord
{
    use ManagesTranslations {
        mutateFormDataBeforeSave as private takeSave;
    }

    #[\Override]
    protected static string $resource = CustomerGroupResource::class;

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [SimulatePriceAction::make()];
    }

    /**
     * Closing a group that has members asks once, naming how many people lose their group prices (U-06).
     */
    #[\Override]
    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->submit(null)
            ->requiresConfirmation(fn (): bool => $this->closesGroupWithMembers())
            ->modalDescription(fn (): string => __('order_ops.group.affected', ['count' => CustomerGroupResource::memberCount($this->getRecord() instanceof CustomerGroup ? $this->getRecord() : null)]).'. '.__('order_ops.group.affected_help'))
            ->action(fn () => $this->save());
    }

    public function closesGroupWithMembers(): bool
    {
        $record = $this->getRecord();

        return CustomerGroupResource::closesGroupWithMembers(
            $record instanceof CustomerGroup ? $record : null,
            (bool) ($this->data['is_active'] ?? false),
            (bool) ($this->data['is_dealer_group'] ?? false),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CustomerGroupResource::withDealerKey($this->takeSave($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return CustomerGroupResource::guardDealerRace(fn (): Model => parent::handleRecordUpdate($record, $data));
    }
}
