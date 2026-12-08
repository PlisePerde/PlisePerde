<?php

declare(strict_types=1);

namespace App\Filament\Resources\PaymentFindings\Pages;

use App\Filament\Resources\PaymentFindings\PaymentFindingResource;
use Filament\Resources\Pages\ListRecords;

final class ListPaymentFindings extends ListRecords
{
    #[\Override]
    protected static string $resource = PaymentFindingResource::class;
}
