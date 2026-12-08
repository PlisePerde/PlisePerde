<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingCarriers\Pages;

use App\Filament\Resources\ShippingCarriers\ShippingCarrierResource;
use Filament\Resources\Pages\EditRecord;

final class EditShippingCarrier extends EditRecord
{
    #[\Override]
    protected static string $resource = ShippingCarrierResource::class;
}
