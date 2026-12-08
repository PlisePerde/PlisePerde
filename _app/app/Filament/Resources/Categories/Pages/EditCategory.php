<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Pages;

use App\Exceptions\Catalog\CategoryCycleException;
use App\Filament\Concerns\ManagesTranslations;
use App\Filament\Concerns\RefreshesAddressAfterSave;
use App\Filament\Concerns\SavesSeoMetadata;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\CategorySiteLink;
use App\Models\Category;
use App\Services\Catalog\CategoryTree;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;

final class EditCategory extends EditRecord
{
    use ManagesTranslations {
        ManagesTranslations::afterSave as private persistCategoryTranslations;
    }
    use RefreshesAddressAfterSave;
    use SavesSeoMetadata;

    #[\Override]
    protected static string $resource = CategoryResource::class;

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [CategorySiteLink::action()];
    }

    protected function afterSave(): void
    {
        $this->persistCategoryTranslations();
        $this->persistSeoMetadata();
    }

    /**
     * Moving the parent goes through CategoryTree so cycles are refused under a lock (KAT-09).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Category) {
            return parent::handleRecordUpdate($record, $data);
        }

        $parentId = $data['parent_id'] ?? null;
        unset($data['parent_id']);

        try {
            $newParent = $parentId === null ? null : Category::query()->whereKey($parentId)->firstOrFail();
            app(CategoryTree::class)->move($record, $newParent);
        } catch (CategoryCycleException) {
            Notification::make()->danger()->title(__('admin.catalog.cycle'))->send();
            $this->halt();
        } catch (LockTimeoutException) {
            Notification::make()->warning()->title(__('admin.catalog.move_busy'))->send();
            $this->halt();
        }

        $record->update($data);

        return $record;
    }
}
