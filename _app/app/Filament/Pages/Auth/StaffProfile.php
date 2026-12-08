<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Enums\StaffRole;
use App\Filament\Pages\ActiveSessions;
use App\Models\User;
use App\Services\Identity\StaffPasswordRule;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/**
 * The staff member's own profile: the same password rule as the staff screen, its words under the field, the member's roles to
 * read and the way to the open sessions (DK-03).
 */
final class StaffProfile extends EditProfile
{
    #[\Override]
    public function form(Schema $schema): Schema
    {
        $form = parent::form($schema);

        return $form->components([
            ...$form->getComponents(withHidden: true),
            TextEntry::make('own_roles')->label(__('admin.users.roles'))->badge()->placeholder('—')
                ->state(function (): array {
                    $user = $this->getUser();

                    return $user instanceof User ? array_values($user->getRoleNames()->map(static fn (string $name): string => StaffRole::tryFrom($name)?->label() ?? $name)->all()) : [];
                }),
        ]);
    }

    #[\Override]
    protected function getPasswordFormComponent(): TextInput
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/edit-profile.form.password.label'))
            ->validationAttribute(__('filament-panels::auth/pages/edit-profile.form.password.validation_attribute'))
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->rule(StaffPasswordRule::rule())
            ->helperText(StaffPasswordRule::hint())
            ->showAllValidationMessages()
            ->autocomplete('new-password')
            ->dehydrated(static fn (#[SensitiveParameter] ?string $state): bool => filled($state))
            ->dehydrateStateUsing(static fn (#[SensitiveParameter] string $state): string => Hash::make($state))
            ->live(debounce: 500)
            ->same('passwordConfirmation');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('ownSessions')->label(__('order_ops.staff_password.sessions'))->color('gray')
                ->visible(static fn (): bool => ActiveSessions::canAccess())->url(static fn (): string => ActiveSessions::getUrl()),
        ];
    }
}
