<?php

declare(strict_types=1);

namespace App\Filament\Resources\WarrantyPolicies\Pages;

use App\Filament\Resources\WarrantyPolicies\WarrantyPolicyResource;
use Filament\Resources\Pages\EditRecord;

final class EditWarrantyPolicy extends EditRecord
{
    #[\Override]
    protected static string $resource = WarrantyPolicyResource::class;
}
