<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\StaffRole;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\EmailKey;
use App\Services\Identity\StaffPasswordRule;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates or renews the developer's protected maintenance account (ADR 0298). Console only. Neither the address nor the
 * password is written anywhere in the code; the password is only hashed and stored.
 */
final readonly class ProtectedAccount
{
    public function __construct(private ValidationFactory $validator, private AuditLogger $audit) {}

    /**
     * @throws ValidationException when the address is not one, or the password is weaker than the staff rule
     */
    public function set(string $name, string $email, string $password): User
    {
        $this->validator->make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', StaffPasswordRule::rule()]],
        )->validate();

        $user = DB::transaction(function () use ($name, $email, $password): User {
            $user = User::query()->where('email_key', EmailKey::of($email))->first() ?? new User(['email' => $email]);
            $user->fill(['name' => $name, 'password' => $password]);
            $user->forceFill(['is_protected' => true, 'email_verified_at' => $user->getAttribute('email_verified_at') ?? now()])->save();
            $user->assignRole(StaffRole::SuperAdmin->value);

            return $user;
        });

        $this->audit->record('security', 'protected_account_set', 'Protected maintenance account set from the console', [], $user);

        return $user;
    }
}
