<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use App\Models\Holiday;
use Filament\Resources\Pages\EditRecord;

final class EditHoliday extends EditRecord
{
    use TellsHolidayImpact;

    #[\Override]
    protected static string $resource = HolidayResource::class;

    protected function afterSave(): void
    {
        $holiday = $this->getRecord();
        assert($holiday instanceof Holiday);
        $this->tellImpact($holiday);
    }
}
