<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Customer\Schemas\PasswordConfirmationRule;
use Filament\Forms\Components\TextInput;

/**
 * The password question of a panel export that carries personal data or settings (G-01): a stolen or unattended session
 * cannot pull a whole list with one click. The per-member counter of {@see PasswordConfirmationRule} limits wrong guesses.
 */
final class ExportPasswordField
{
    public static function make(): TextInput
    {
        return TextInput::make('password')
            ->label(__('admin_export.password'))
            ->helperText(__('admin_export.password_help'))
            ->password()
            ->required()
            ->dehydrated(false)
            ->rule(static fn (): \Closure => PasswordConfirmationRule::make());
    }
}
