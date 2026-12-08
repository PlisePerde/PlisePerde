<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\FaqInfoPageResource;

final class EditFaqInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = FaqInfoPageResource::class;
}
