<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Actions\Catalog\SaveProduct;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\RefreshesAddressAfterSave;
use App\Filament\Concerns\SavesSeoMetadata;
use App\Filament\Resources\Products\ProductListActions;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\ProductSiteLink;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Widgets\ProductReadinessWidget;
use App\Filament\Schemas\ContentBlocksState;
use App\Models\Product;
use App\Services\Catalog\ClaimAdvice;
use App\Services\Catalog\ProductDescriptionBlocks;
use App\Services\Catalog\ProductFormState;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Widgets\WidgetConfiguration;

final class EditProduct extends EditRecord
{
    use RefreshesAddressAfterSave;
    use SavesSeoMetadata;

    #[\Override]
    protected static string $resource = ProductResource::class;

    /**
     * Texts, slugs, categories, packaging and tags are written after the product row; one failure must not leave a half product (RP-001).
     */
    #[\Override]
    protected ?bool $hasDatabaseTransactions = true;

    /** @var array{translations: array<string, array<string, mixed>>, category_ids: list<int>, primary_category_id: ?int, packaging: ?array<string, int>, tags: array<string, list<string>>, colour_ids: list<int>, colour_series_id: ?int}|null */
    private ?array $submitted = null;

    /** @var array<string, array<int|string, mixed>> */
    private array $blocks = [];

    /**
     * @return array<int, class-string|WidgetConfiguration>
     */
    protected function getHeaderWidgets(): array
    {
        $record = $this->getRecord();

        return $record instanceof Product && ($record->status !== PublicationStatus::Published || app(ClaimAdvice::class)->for($record) !== []) ? [ProductReadinessWidget::class] : [];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [ProductSiteLink::action(), ProductListActions::duplicate()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if (! $record instanceof Product) {
            return $data;
        }

        $data = app(ProductFormState::class)->fill($record, $data);
        $blocks = app(ProductDescriptionBlocks::class);

        foreach (array_keys((array) $data['translations']) as $locale) {
            $data['translations'][$locale]['blocks'] = array_map(ContentBlocksState::block(...), $blocks->of($record, (string) $locale));
        }

        return $data;
    }

    /**
     * The product type never changes after the first publication (KAT-02), even when the request tries to.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof Product && $record->published_at !== null) {
            unset($data['type']);
        }

        // The form does not send the price columns of a role without `edit_prices`; a tampered request is dropped here as well.
        if (! ProductForm::mayEditPrices()) {
            $data = array_diff_key($data, array_flip(ProductForm::PRICE_COLUMNS));
        }

        $this->submitted = app(ProductFormState::class)->read($this->form->getRawState(), (array) ($data['translations'] ?? []));
        // The blocks come from the checked form data, where an uploaded file is already a stored path.
        $this->blocks = array_map(static fn (array $texts): array => (array) ($texts['blocks'] ?? []), (array) ($data['translations'] ?? []));
        unset($data['translations']);

        return $data;
    }

    protected function afterSave(): void
    {
        $product = $this->getRecord();

        if ($product instanceof Product && $this->submitted !== null) {
            app(SaveProduct::class)->handle($product, $this->submitted);
            app(ProductDescriptionBlocks::class)->save($product, $this->blocks);
        }

        $this->persistSeoMetadata();
    }
}
