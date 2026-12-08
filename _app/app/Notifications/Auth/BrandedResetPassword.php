<?php

declare(strict_types=1);

namespace App\Notifications\Auth;

use App\Enums\QueueName;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use SensitiveParameter;

/**
 * Filament's reset notification with the shop's own message: same single-use link, our wording in the member's language.
 * The queued payload holds the reset token, so it is stored encrypted (BLD-05).
 */
final class BrandedResetPassword extends ResetPassword implements ShouldBeEncrypted
{
    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(#[SensitiveParameter] string $token)
    {
        parent::__construct($token);

        $this->onQueue(QueueName::Notifications->value);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function toMail($notifiable): PasswordResetMail
    {
        assert($notifiable instanceof User);
        $minutes = config()->integer('auth.passwords.'.config()->string('auth.defaults.passwords').'.expire');

        return new PasswordResetMail($notifiable->preferred_locale ?? app()->getLocale(), (string) ($notifiable->first_name ?? $notifiable->name), $this->url, $minutes)->to($notifiable->email);
    }
}
