<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Legal\MembershipAcceptances;
use Illuminate\Support\Facades\DB;

/**
 * A new member account with the accepted membership text, saved together (CK-003: full name, e-mail address and password only;
 * phone and marketing choices are made later in the profile).
 */
final readonly class CustomerRegistration
{
    public function __construct(private MembershipAcceptances $acceptances) {}

    /**
     * @param  array<string, mixed>  $data  validated registration form data
     */
    public function register(array $data, string $email, ?string $countryCode, string $locale, ?string $ip, ?string $userAgent): User
    {
        return DB::transaction(function () use ($data, $email, $countryCode, $locale, $ip, $userAgent): User {
            $user = new User([...FullName::split((string) $data['name']), 'email' => $email, 'preferred_locale' => $locale]);
            $user->country_code = $countryCode;
            $user->status = UserStatus::Active->value;
            $user->password = (string) $data['password'];
            $user->save();

            $versionId = $this->acceptances->currentVersionId($locale);

            if ($versionId !== null) {
                $this->acceptances->record($user, $versionId, $ip, $userAgent);
            }

            return $user;
        });
    }
}
