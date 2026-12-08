<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Contracts\TranslatedResource;
use App\Models\Contracts\Translatable;
use App\Services\Localization\TranslationWriter;

/**
 * Create/Edit page behaviour for records with translation tables: fills the language tabs, strips them from the
 * model attributes and writes them after the record is saved. The resource implements TranslatedResource.
 */
trait ManagesTranslations
{
    /** @var array<string, array<string, mixed>> */
    private array $submittedTranslations = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        /** @var class-string<TranslatedResource> $resource */
        $resource = static::getResource();

        $data['translations'] = app(TranslationWriter::class)->read(
            $record instanceof Translatable ? $record : null,
            $resource::translatedFields(),
            $resource::hasSlugs(),
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->takeTranslations($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->takeTranslations($data);
    }

    protected function afterSave(): void
    {
        $this->persistTranslations();
    }

    protected function afterCreate(): void
    {
        $this->persistTranslations();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function takeTranslations(array $data): array
    {
        $this->submittedTranslations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        unset($data['translations']);

        return $data;
    }

    private function persistTranslations(): void
    {
        $record = $this->getRecord();
        /** @var class-string<TranslatedResource> $resource */
        $resource = static::getResource();

        if (! $record instanceof Translatable) {
            return;
        }

        app(TranslationWriter::class)->write($record, $this->submittedTranslations, $resource::translatedFields(), $resource::foldedFields(), $resource::hasSlugs());
    }
}
