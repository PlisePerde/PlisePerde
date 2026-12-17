<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporatePages\Pages;

use App\Filament\Resources\CorporatePages\ChildSafetyPageResource;

/**
 * The Child Safety page's edit form under Settings › Legal: the corporate page form, saved the same way (ADR-0827).
 */
final class EditChildSafetyPage extends EditCorporatePageRecord
{
    #[\Override]
    protected static string $resource = ChildSafetyPageResource::class;
}
