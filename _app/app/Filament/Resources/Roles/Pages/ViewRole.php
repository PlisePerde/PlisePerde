<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ViewRole as ShieldViewRole;

final class ViewRole extends ShieldViewRole
{
    #[\Override]
    protected static string $resource = RoleResource::class;
}
