<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locales\Pages;

use App\Filament\Resources\Locales\LocaleResource;
use Filament\Resources\Pages\EditRecord;

final class EditLocale extends EditRecord
{
    #[\Override]
    protected static string $resource = LocaleResource::class;
}
