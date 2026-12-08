<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\Pages;

use App\Filament\Concerns\ManagesTranslations;
use App\Filament\Resources\OptionGroups\OptionGroupResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateOptionGroup extends CreateRecord
{
    use ManagesTranslations;

    #[\Override]
    protected static string $resource = OptionGroupResource::class;
}
