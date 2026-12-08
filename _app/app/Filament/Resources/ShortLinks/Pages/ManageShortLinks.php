<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinks\Pages;

use App\Filament\Resources\ShortLinks\ShortLinkResource;
use App\Models\Slug;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageShortLinks extends ManageRecords
{
    #[\Override]
    protected static string $resource = ShortLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->using(static fn (array $data): Slug => ShortLinkResource::persist(null, $data))];
    }
}
