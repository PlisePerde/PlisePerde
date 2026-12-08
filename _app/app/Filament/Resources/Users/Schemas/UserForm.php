<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Authorization\RoleCeiling;
use App\Authorization\SuperAdminLimit;
use App\Enums\StaffRole;
use App\Filament\Schemas\FormLayout;
use App\Models\Role;
use App\Models\User;
use App\Services\Identity\StaffPasswordRule;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class UserForm
{
    /**
     * Choosing the super admin role is refused once the account cap is reached (PKG-06); an account that already has it keeps it.
     */
    private static function superAdminLimitRule(?User $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $superAdminId = Role::query()->where('name', StaffRole::SuperAdmin->value)->value('id');
            $limit = app(SuperAdminLimit::class);

            if ($superAdminId === null || ! in_array($superAdminId, (array) $value, false) || $record?->hasRole(StaffRole::SuperAdmin->value) === true || $limit->allowsAnother()) {
                return;
            }

            $fail(__('admin.errors.super_admin_limit', ['max' => $limit->max()]));
        };
    }

    /**
     * Role names the signed-in actor may hand out: the super admin role is assigned by a super admin only (privilege escalation guard).
     *
     * @return list<string>
     */
    private static function assignableRoleNames(): array
    {
        $actor = auth()->user();
        $isSuperAdmin = $actor instanceof User && $actor->hasRole(StaffRole::SuperAdmin->value);

        return $isSuperAdmin
            ? StaffRole::names()
            : array_values(array_diff(StaffRole::names(), [StaffRole::SuperAdmin->value]));
    }

    /**
     * Refuses the super admin role from a non-super-admin actor even when the request bypasses the option list; keeping it is not a grant.
     */
    private static function superAdminGrantRule(?User $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $superAdminId = Role::query()->where('name', StaffRole::SuperAdmin->value)->value('id');

            if ($superAdminId === null || ! in_array($superAdminId, (array) $value, false) || $record?->hasRole(StaffRole::SuperAdmin->value) === true) {
                return;
            }

            if (! in_array(StaffRole::SuperAdmin->value, self::assignableRoleNames(), true)) {
                $fail(__('admin.errors.super_admin_grant_forbidden'));
            }
        };
    }

    /**
     * The last super admin keeps the role: removing it would lock the panel out (the delete path is guarded the same way).
     */
    private static function lastSuperAdminKeepsRoleRule(?User $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (! $record instanceof User || ! $record->isLastSuperAdmin()) {
                return;
            }

            $superAdminId = Role::query()->where('name', StaffRole::SuperAdmin->value)->value('id');

            if (! in_array($superAdminId, (array) $value, false)) {
                $fail(__('admin.errors.last_super_admin'));
            }
        };
    }

    /**
     * The workshop and installer roles are held alone: any second role would lift their limits (PER-08).
     */
    private static function restrictedRoleStandsAloneRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            /** @var list<string> $names */
            $names = Role::query()->whereKey((array) $value)->pluck('name')->all();

            if (! RoleCeiling::combinationAllowed($names)) {
                $fail(__('admin_roles.restricted_role_alone'));
            }
        };
    }

    /**
     * Changing the sign-in e-mail or password of an existing account asks the acting staff member for their own password again.
     */
    private static function changesSignInDetails(Get $get, ?User $record): bool
    {
        return $record instanceof User && (filled($get('password')) || trim((string) $get('email')) !== (string) $record->email);
    }

    public static function configure(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.account'), [
                TextInput::make('name')
                    ->label(__('admin.users.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('admin.users.email'))
                    ->email()
                    ->required()
                    ->maxLength(254)
                    ->unique(ignoreRecord: true)
                    ->helperText(static fn (string $operation): ?string => $operation === 'create' ? (string) __('staff_access.password_by_link') : null)
                    ->live(onBlur: true),
                Select::make('roles')
                    ->label(__('admin.users.roles'))
                    ->relationship(
                        name: 'roles',
                        titleAttribute: 'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => $query->whereIn('name', self::assignableRoleNames()),
                    )
                    ->getOptionLabelFromRecordUsing(static fn (Model $record): string => $record instanceof Role
                        ? (StaffRole::tryFrom($record->name)?->label() ?? $record->name)
                        : '')
                    ->multiple()
                    ->preload()
                    ->required()
                    ->rules([
                        self::superAdminGrantRule(...),
                        self::superAdminLimitRule(...),
                        self::lastSuperAdminKeepsRoleRule(...),
                        self::restrictedRoleStandsAloneRule(...),
                    ])->columnSpanFull(),
                TextInput::make('password')
                    ->label(__('admin.users.password'))
                    ->password()
                    ->revealable()
                    ->minLength(config()->integer('panel_limits.password.min_length'))
                    ->rule(StaffPasswordRule::rule())
                    ->helperText(StaffPasswordRule::hint())
                    ->hiddenOn('create')
                    ->dehydrated(static fn (?string $state): bool => filled($state))
                    ->live(onBlur: true),
                TextInput::make('actor_password')
                    ->label(__('admin.users.actor_password'))
                    ->helperText(__('admin.users.actor_password_help'))
                    ->password()
                    ->currentPassword()
                    ->required()
                    ->visible(self::changesSignInDetails(...))
                    ->dehydrated(false),
            ]),
        ]);
    }
}
