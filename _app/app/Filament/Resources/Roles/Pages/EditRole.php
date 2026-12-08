<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Authorization\RoleCeiling;
use App\Filament\Resources\Roles\Concerns\RefusesForbiddenRoleChanges;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Support\RoleFormPermissions;
use App\Models\Role;
use App\Services\Staff\RolePermissionDiff;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Override;

final class EditRole extends ShieldEditRole
{
    use RefusesForbiddenRoleChanges;

    #[Override]
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);
        $data['guard_name'] = $this->getRecord()->getAttribute('guard_name');
        $this->refuseForbiddenRoleChange((string) $this->getRecord()->getAttribute('name'), (string) ($data['name'] ?? ''), $this->permissions);
        // The screen does not list every permission a role holds; syncing only the ticked ones would strip the rest (TD-176).
        $record = $this->getRecord();
        $this->permissions = $this->permissions->merge($record instanceof Role ? RoleFormPermissions::hiddenAmong(RolePermissionDiff::namesOf($record)) : [])->unique()->values();

        return $data;
    }

    /**
     * Only the permissions that really change are attached or detached: `syncPermissions` detaches and re-attaches the whole set, which
     * the audit log would record as every permission removed and added (TD-197).
     */
    #[Override]
    protected function afterSave(): void
    {
        $role = $this->getRecord();

        if (! $role instanceof Role) {
            return;
        }

        $diff = RolePermissionDiff::between(RolePermissionDiff::namesOf($role), array_values($this->permissions->map(strval(...))->all()));
        $guard = (string) $role->guard_name;
        $permission = Utils::getPermissionModel();

        if ($diff['removed'] !== []) {
            $role->revokePermissionTo($permission::query()->whereIn('name', $diff['removed'])->where('guard_name', $guard)->get());
        }

        if ($diff['added'] !== []) {
            $role->givePermissionTo(array_map(static fn (string $name) => $permission::firstOrCreate(['name' => $name, 'guard_name' => $guard]), $diff['added']));
        }
    }

    /**
     * Saving asks once, naming every permission that comes and goes and how many people it touches (DG-02).
     */
    #[Override]
    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->submit(null)->requiresConfirmation()
            ->modalDescription(fn (): string => $this->changeSummary())
            ->action(fn () => $this->save());
    }

    public function changeSummary(): string
    {
        $record = $this->getRecord();
        $current = $record instanceof Role ? RolePermissionDiff::namesOf($record) : [];
        $selected = array_values(array_unique([...RoleFormPermissions::ticked((array) $this->data), ...RoleFormPermissions::hiddenAmong($current)]));
        $diff = RolePermissionDiff::between($current, $selected);
        $labels = RoleFormPermissions::labels();

        $summary = (string) __('order_ops.roles.confirm', [
            'people' => $record instanceof Role ? $record->users()->where('users.is_protected', false)->count() : 0,
            'added' => RolePermissionDiff::listed($diff['added'], $labels),
            'removed' => RolePermissionDiff::listed($diff['removed'], $labels),
        ]);
        $refusal = $this->ceilingRefusal($selected);

        return $refusal === null ? $summary : $refusal.' '.$summary;
    }

    /**
     * The limit of the workshop and installer roles named before the confirmation, not after it (TD-240).
     *
     * @param  list<string>  $selected
     */
    private function ceilingRefusal(array $selected): ?string
    {
        $name = (string) data_get($this->data, 'name', '');
        $violations = RoleCeiling::violations($name, $selected);

        return $violations === [] ? null : $this->ceilingMessage($name, $violations);
    }

    /**
     * @return array<int, Action>
     */
    #[Override]
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn (): bool => RoleResource::isDeletable($this->getRecord()))];
    }
}
