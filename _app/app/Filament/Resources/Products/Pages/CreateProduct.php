<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Actions\Catalog\SaveProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\Catalog\ProductDescriptionBlocks;
use App\Services\Catalog\ProductFormState;
use Filament\Resources\Pages\CreateRecord;

final class CreateProduct extends CreateRecord
{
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
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->submitted = app(ProductFormState::class)->read($this->form->getRawState(), (array) ($data['translations'] ?? []));
        // The blocks come from the checked form data, where an uploaded file is already a stored path.
        $this->blocks = array_map(static fn (array $texts): array => (array) ($texts['blocks'] ?? []), (array) ($data['translations'] ?? []));
        unset($data['translations']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $product = $this->getRecord();

        if ($product instanceof Product && $this->submitted !== null) {
            app(SaveProduct::class)->handle($product, $this->submitted);
            app(ProductDescriptionBlocks::class)->save($product, $this->blocks);
        }
    }
}
