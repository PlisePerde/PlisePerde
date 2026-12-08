<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locales\Pages;

use App\Filament\Resources\Locales\LocaleResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateLocale extends CreateRecord
{
    #[\Override]
    protected static string $resource = LocaleResource::class;

    /**
     * A new language is never on and never the default: switching on goes through the readiness check.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'is_active' => false, 'is_default' => false, 'default_key' => null];
    }
}
