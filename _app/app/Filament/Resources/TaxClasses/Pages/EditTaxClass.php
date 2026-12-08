<?php

declare(strict_types=1);

namespace App\Filament\Resources\TaxClasses\Pages;

use App\Filament\Resources\TaxClasses\TaxClassResource;
use Filament\Resources\Pages\EditRecord;

final class EditTaxClass extends EditRecord
{
    #[\Override]
    protected static string $resource = TaxClassResource::class;
}
