<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\UserStatus;
use App\Exceptions\Customers\ContactEmailConflictException;
use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Finds the account of a person who wrote to us without one (dealer application) or opens it. The person
 * sets their own password later through a reset link; staff never choose one (MUS-91). A phone number another account
 * already holds is left off instead of failing the whole step.
 */
final readonly class ContactCustomers
{
    public function __construct(private PhoneNormalizer $phones) {}

    /**
     * @throws ContactEmailConflictException
     */
    public function forContact(string $contactName, string $companyName, string $email, string $phone, string $locale): User
    {
        $existing = User::query()->where('email_key', EmailKey::of($email))->first();

        if ($existing instanceof User) {
            return $existing;
        }

        $number = $this->phones->toE164($phone);
        $parts = explode(' ', trim($contactName), 2);
        $user = new User(['name' => $contactName, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? $companyName, 'email' => $email, 'preferred_locale' => $locale, 'password' => Hash::make(Str::random(48))]);
        $user->status = UserStatus::Active->value;
        $user->forceFill(['phone' => $number]);

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            // A parallel request took the e-mail or the number between the check and the write: use that account, or go on without the number.
            $winner = User::query()->where('email_key', EmailKey::of($email))->first();

            if ($winner instanceof User) {
                return $winner;
            }

            // Only the address column can still refuse it once the number is left off: its collation also folds accents (S5-105).
            if (User::query()->where('email', $email)->exists()) {
                throw new ContactEmailConflictException('The address collides with another account.');
            }

            $user->forceFill(['phone' => null])->save();
        }

        return $user;
    }
}
