<?php

declare(strict_types=1);

namespace App\Services\Customers\Dashboard;

use App\Filament\Customer\Pages\Addresses;
use App\Filament\Customer\Pages\Profile;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Messaging\ConsentTexts;
use App\Services\Messaging\OtpDelivery;
use App\Settings\SecuritySettings;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;

/**
 * How complete the member's account is: name, a verified e-mail address, a phone number, at least one saved address and a recorded
 * marketing-permission choice (counted only while a consent text is published, because the profile offers no choice before that).
 * The number has to be proved only while the shop can send the code; without SMS a saved number is enough, so every step the card
 * asks for can actually be finished. A choice is a saved profile (`users.marketing_choice_at`, "no" included) or any row in the
 * consent ledger. Every step links to the page that completes it.
 */
final readonly class ProfileCompletion
{
    public function __construct(private ConsentTexts $texts, private SecuritySettings $security, private OtpDelivery $codes) {}

    /**
     * @return array{
     *     percent: int,
     *     steps: list<array{key: string, done: bool, label: string, benefit: string, url: string}>,
     *     missing: list<array{label: string, url: string}>,
     * }
     */
    public function for(User $user): array
    {
        $steps = [];

        // CK-001: the address is only asked to be confirmed while verification is switched on.
        if ($this->security->email_verification_required) {
            $steps[] = $this->step('email', $user->email_verified_at !== null, Filament::getEmailVerificationPromptUrl() ?? Profile::getUrl());
        }

        // CK-003: registration takes one full-name field, so a single word is a complete name.
        $steps[] = $this->step('name', filled($user->first_name), Profile::getUrl());
        $steps[] = $this->codes->smsIsOpen()
            ? $this->step('phone', $user->phone !== null && $user->phone_verified_at !== null, Profile::getUrl())
            : $this->step('phone_saved', $user->phone !== null, Profile::getUrl());
        // `tableAction` opens the new-address window as the page arrives.
        $steps[] = $this->step('address', CustomerAddress::query()->where('user_id', $user->id)->exists(), Addresses::getUrl(['tableAction' => 'create']));

        if ($this->texts->current(app()->getLocale()) !== null) {
            $steps[] = $this->step('consent', $user->getAttribute('marketing_choice_at') !== null || $this->consentRecorded($user), Profile::getUrl());
        }

        $missing = array_values(array_filter($steps, static fn (array $step): bool => ! $step['done']));

        return [
            'percent' => (int) round((count($steps) - count($missing)) / count($steps) * 100),
            'steps' => $steps,
            'missing' => array_map(static fn (array $step): array => ['label' => $step['label'], 'url' => $step['url']], $missing),
        ];
    }

    /**
     * @return array{key: string, done: bool, label: string, benefit: string, url: string}
     */
    private function step(string $key, bool $done, string $url): array
    {
        return [
            'key' => $key,
            'done' => $done,
            'label' => (string) __('account_dashboard.profile.missing.'.$key),
            'benefit' => (string) __('account_dashboard.profile.benefit.'.$key),
            'url' => $url,
        ];
    }

    private function consentRecorded(User $user): bool
    {
        $keys = array_values(array_filter([EmailKey::of($user->email), $user->phone]));

        return DB::table('consents')->where('purpose', 'marketing')->where(static function ($query) use ($user, $keys): void {
            $query->where('user_id', $user->id)->orWhereIn('recipient_key', $keys);
        })->exists();
    }
}
