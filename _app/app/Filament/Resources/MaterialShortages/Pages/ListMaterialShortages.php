<?php

declare(strict_types=1);

namespace App\Filament\Resources\MaterialShortages\Pages;

use App\Filament\Concerns\KeepsFiltersOutOfTheAddress;
use App\Filament\Pages\PurchaseSuggestionsPage;
use App\Filament\Resources\MaterialShortages\MaterialShortageResource;
use App\Models\MaterialShortage;
use App\Services\Purchasing\IncomingMaterial;
use App\Services\Purchasing\ShortageDecisionData;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Collection;

final class ListMaterialShortages extends ListRecords
{
    use KeepsFiltersOutOfTheAddress;

    #[\Override]
    protected static string $resource = MaterialShortageResource::class;

    /** @var array<int, array{free: int, on_order: int, incoming: array{date: string|null, number: string, supplier: string}|null}> read in this request only */
    private array $materials = [];

    /**
     * Stock and purchasing facts of a material; the whole page is read at once the first time one is asked for.
     *
     * @return array{free: int, on_order: int, incoming: array{date: string|null, number: string, supplier: string}|null}
     */
    public function materialFacts(int $materialId): array
    {
        if (! array_key_exists($materialId, $this->materials)) {
            $records = $this->getTableRecords();
            $ids = collect($records instanceof Collection ? $records->all() : $records->items())->map(static fn (mixed $record): int => $record instanceof MaterialShortage ? $record->material_id : 0)->push($materialId)->unique()->values()->all();
            $incoming = app(IncomingMaterial::class)->earliest($ids);
            $free = app(ShortageDecisionData::class)->freeStock($ids);
            $onOrder = app(ShortageDecisionData::class)->onOrder($ids);

            foreach ($ids as $id) {
                $this->materials[$id] = ['free' => $free[$id], 'on_order' => $onOrder[$id] ?? 0, 'incoming' => $incoming[$id] ?? null];
            }
        }

        return $this->materials[$materialId];
    }

    /**
     * @return array{date: string|null, number: string, supplier: string}|null
     */
    public function incomingFor(int $materialId): ?array
    {
        return $this->materialFacts($materialId)['incoming'];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('suggestions')->label(__('order_ops.shortage.suggestions'))->color('gray')
                ->visible(static fn (): bool => PurchaseSuggestionsPage::canAccess())
                ->url(static fn (): string => PurchaseSuggestionsPage::getUrl()),
        ];
    }
}
