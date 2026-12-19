<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\VideosInfoPageResource;

final class EditVideosInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = VideosInfoPageResource::class;
}
