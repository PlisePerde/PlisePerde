<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\Concerns\RefusesForbiddenRoleChanges;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole as ShieldCreateRole;
use BezhanSalleh\FilamentShield\Support\Utils;

final class CreateRole extends ShieldCreateRole
{
    use RefusesForbiddenRoleChanges;

    #[\Override]
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[\Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = parent::mutateFormDataBeforeCreate($data);
        $data['guard_name'] = Utils::getFilamentAuthGuard();
        $this->refuseForbiddenRoleChange('', (string) ($data['name'] ?? ''), $this->permissions);

        return $data;
    }
}
