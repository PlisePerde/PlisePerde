<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Authorization\RoleCeiling;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Users\Actions\StaffAccountActions;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class UsersTable
{
    private const int STALE_LOGIN_DAYS = 90;

    /**
     * Accounts that set up an authenticator app or the e-mail code.
     *
     * @return Builder<User>
     */
    private static function withSecondFactor(): Builder
    {
        return User::query()->whereNotNull('app_authentication_secret')->orWhere('has_email_authentication', true)->select('id');
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.users.name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('admin.users.email'))->searchable()->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('admin.users.roles'))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => StaffRole::tryFrom($state)?->label() ?? $state)
                    ->description(static fn (User $record): ?string => RoleCeiling::combinationAllowed(array_values($record->roles->map(static fn (Model $role): string => (string) $role->getAttribute('name'))->all())) ? null : (string) __('admin_roles.role_conflict')),
                TextColumn::make('status')
                    ->label(__('admin_users.status'))
                    ->badge()
                    ->color(static fn (string $state): string => $state === UserStatus::Active->value ? 'success' : 'gray')
                    ->formatStateUsing(static fn (string $state): string => __('admin_users.statuses.'.$state)),
                IconColumn::make('two_factor')
                    ->label(__('admin.users.two_factor'))
                    ->boolean()
                    ->state(static fn (User $record): bool => filled($record->app_authentication_secret) || $record->has_email_authentication),
                TextColumn::make('last_login_at')->label(__('admin.users.last_login'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('roles')->label(__('admin_queue_tables.role'))->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(static fn (Role $record): string => StaffRole::tryFrom($record->name)?->label() ?? $record->name),
                SelectFilter::make('status')->label(__('admin_users.status'))
                    ->options(collect(UserStatus::cases())->filter(static fn (UserStatus $status): bool => trans()->has('admin_users.statuses.'.$status->value))->mapWithKeys(static fn (UserStatus $status): array => [$status->value => __('admin_users.statuses.'.$status->value)])->all()),
                TernaryFilter::make('second_factor')->label(__('admin.users.two_factor'))
                    ->queries(
                        true: static fn (Builder $query): Builder => $query->whereIn('id', self::withSecondFactor()),
                        false: static fn (Builder $query): Builder => $query->whereNotIn('id', self::withSecondFactor()),
                        blank: static fn (Builder $query): Builder => $query,
                    ),
                Filter::make('stale_login')->label(__('small_hints.stale_login', ['days' => self::STALE_LOGIN_DAYS]))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->whereIn('id', User::query()->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays(self::STALE_LOGIN_DAYS))->select('id'))),
            ])
            ->recordActions([
                EditAction::make(),
                StaffAccountActions::suspend(),
                StaffAccountActions::reactivate(),
                StaffAccountActions::sendPasswordLink(),
                StaffAccountActions::resetMfa(),
            ]);
    }
}
