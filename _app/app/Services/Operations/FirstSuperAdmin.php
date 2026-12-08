<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\StaffRole;
use App\Exceptions\SuperAdminAlreadyExistsException;
use App\Models\User;
use App\Services\Identity\BreachedPasswords;
use App\Services\Identity\EmailKey;
use Closure;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Creates the first super admin of a live install (ROL-01). Refuses when one already exists, so a re-run never
 * adds a second account. The password is only hashed and stored; it is never logged or returned.
 */
final readonly class FirstSuperAdmin
{
    private const int MAX_TEXT_LENGTH = 255;

    public function __construct(private ValidationFactory $validator) {}

    public function exists(): bool
    {
        // The developer's protected account is not the shop's administrator: a live install still creates its own.
        return User::query()
            ->where('is_protected', false)
            ->whereHas('roles', static fn ($roles) => $roles->whereIn('name', [StaffRole::SuperAdmin->value]))
            ->exists();
    }

    /**
     * @throws ValidationException when a value is missing, the e-mail is taken or the password is weak
     * @throws SuperAdminAlreadyExistsException when a super admin is already present
     */
    public function create(string $name, string $email, string $password): User
    {
        $this->validator->make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:'.self::MAX_TEXT_LENGTH],
                'email' => ['required', 'email', 'max:'.self::MAX_TEXT_LENGTH, static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && User::query()->where('email_key', EmailKey::of($value))->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                }],
                'password' => ['required', 'string', $this->passwordRule()],
            ],
        )->validate();

        return DB::transaction(function () use ($name, $email, $password): User {
            if ($this->exists()) {
                throw SuperAdminAlreadyExistsException::create();
            }

            $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(StaffRole::SuperAdmin->value);

            return $user;
        });
    }

    private function passwordRule(): Password
    {
        return BreachedPasswords::guard(Password::min(config()->integer('panel_limits.password.min_length'))->letters()->mixedCase()->numbers()->symbols());
    }
}
