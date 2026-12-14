<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use App\Services\Settings\RasterLogo;
use App\Services\Store\OpeningHoursText;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\LegalSettings;
use Throwable;

/**
 * The parts every e-mail carries around its text (notifications.md §6, BLD-18): the logos for a light and a dark
 * background, the contact and legal details of the shop, and the way to the communication preferences. All of it comes
 * from the settings; when they cannot be read (database down) the message still leaves, without these parts.
 */
final readonly class MailChrome
{
    /**
     * @return array{light: string|null, dark: string|null}
     */
    public function logos(): array
    {
        return $this->safe(function (): array {
            $general = app(GeneralSettings::class);

            return ['light' => $this->address(app(RasterLogo::class)->path()), 'dark' => $this->address($general->logo_mail)];
        }, ['light' => null, 'dark' => null]);
    }

    /**
     * Contact details, opening hours and the legal identity of the seller, one line each; empty settings add nothing.
     *
     * @return list<string>
     */
    public function footerLines(string $locale): array
    {
        return $this->safe(function () use ($locale): array {
            $contact = app(ContactSettings::class);
            $legal = app(LegalSettings::class);
            $address = implode(', ', array_filter(array_map(trim(...), [$contact->address_street, $contact->address_neighbourhood, trim($contact->address_postal_code.' '.$contact->address_district), $contact->address_city])));
            $lines = [
                (string) $legal->company_title,
                $address,
                implode(' · ', array_filter([trim($contact->phone_display), trim($contact->email)])),
                ...app(OpeningHoursText::class)->lines($locale),
                $this->seller('tax_office', $legal->tax_office, $locale),
                $this->seller('tax_number', $legal->tax_number, $locale),
                $this->labelled('mersis', $legal->mersis_number, $locale),
                $this->seller('trade_registry', $legal->trade_registry_number, $locale),
                $this->seller('chamber', $legal->chamber_name[$locale] ?? null, $locale),
                $this->labelled('kep', $legal->kep_address, $locale),
            ];

            return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
        }, []);
    }

    /**
     * Where a member manages which optional messages they get.
     */
    public function preferencesUrl(?string $locale = null): ?string
    {
        return $this->safe(static function () use ($locale): string {
            $paths = app(CustomerPanelPaths::class);

            return SiteUrl::to($paths->profile($paths->memberLocale($locale ?? $paths->defaultLocale())));
        }, null);
    }

    private function labelled(string $key, ?string $value, string $locale): string
    {
        $value = trim((string) $value);

        return $value === '' ? '' : __('mail.chrome.'.$key, [], $locale).': '.$value;
    }

    /**
     * A registration detail of the seller under its label of lang/{locale}/seller.php (TCB-07).
     */
    private function seller(string $key, ?string $value, string $locale): string
    {
        $value = trim((string) $value);

        return $value === '' ? '' : __('seller.'.$key, [], $locale).': '.$value;
    }

    private function address(?string $logo): ?string
    {
        if ($logo === null || $logo === '') {
            return null;
        }

        return filter_var($logo, FILTER_VALIDATE_URL) !== false ? $logo : asset('storage/'.ltrim($logo, '/'));
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $read
     * @param  T  $otherwise
     * @return T
     */
    private function safe(\Closure $read, mixed $otherwise): mixed
    {
        try {
            return $read();
        } catch (Throwable $exception) {
            report($exception);

            return $otherwise;
        }
    }
}
