<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Data\Identity\LoginIdentifier;
use App\Enums\LoginIdentifierType;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One login field for e-mail, dealer code or phone. Detection order: "@" means e-mail, then a dealer-code shape, then a
 * phone number (CP-07). Finding the account never tells the visitor which part was wrong (ERR-08). A phone number only finds an
 * account once its holder has proved it (ADR-0120), so nobody can take over sign-in by typing another person's number.
 */
final readonly class LoginIdentifierDetector
{
    public function __construct(private DealerCode $dealerCodes, private PhoneNormalizer $phones) {}

    public function detect(string $input, ?string $country = null): ?LoginIdentifier
    {
        $text = trim($input);

        if ($text === '') {
            return null;
        }

        if (str_contains($text, '@')) {
            return filter_var($text, FILTER_VALIDATE_EMAIL) === false ? null : new LoginIdentifier(LoginIdentifierType::Email, EmailKey::of($text));
        }

        $dealer = $this->dealerCodes->parse($text);

        if ($dealer !== null) {
            return new LoginIdentifier(LoginIdentifierType::DealerCode, $dealer);
        }

        $phone = $this->phones->toE164($text, $country);

        return $phone === null ? null : new LoginIdentifier(LoginIdentifierType::Phone, $phone);
    }

    public function find(string $input, ?string $country = null): ?User
    {
        $identifier = $this->detect($input, $country);

        if (! $identifier instanceof LoginIdentifier) {
            return null;
        }

        $column = match ($identifier->type) {
            LoginIdentifierType::Email => 'email_key',
            LoginIdentifierType::DealerCode => 'dealer_number',
            LoginIdentifierType::Phone => 'phone',
        };

        return User::query()
            ->where($column, $identifier->key)
            ->where('status', UserStatus::Active->value)
            ->when($identifier->type === LoginIdentifierType::Phone, static fn ($query) => $query->whereNotNull('phone_verified_at'))
            // A dealer code opens an account only while its holder is in the active dealer group (MUS-23, MUS-51).
            ->when($identifier->type === LoginIdentifierType::DealerCode, static fn (Builder $query): Builder => $query->whereExists(
                DB::table('customer_groups')->whereColumn('customer_groups.id', 'users.customer_group_id')->where('is_dealer_group', true)->where('is_active', true),
            ))
            ->limit(2)
            ->get()
            // Accounts may share a number; a number that opens more than one account opens none, so sign-in never guesses (ADR-0120).
            ->whenNotEmpty(static fn ($found) => $identifier->type === LoginIdentifierType::Phone && $found->count() > 1 ? $found->take(0) : $found)
            ->first();
    }
}
