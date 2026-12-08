<?php

declare(strict_types=1);

namespace App\Services\Errors;

use App\Settings\ContactSettings;
use Throwable;

/**
 * Contact details for error pages; must never fail while the database is down (ERR-03). When the settings cannot be read it falls back to `maintenance.fallback_contact` (environment keys, all four required).
 */
final class ErrorContact
{
    /**
     * @return array{phone_display: string, phone_e164: string, whatsapp_e164: string, email: string}|null
     */
    public function resolve(): ?array
    {
        try {
            $contact = app(ContactSettings::class);

            return [
                'phone_display' => $contact->phone_display,
                'phone_e164' => $contact->phone_e164,
                'whatsapp_e164' => $contact->whatsapp_e164,
                'email' => $contact->email,
            ];
        } catch (Throwable) {
            return $this->fallback();
        }
    }

    /**
     * @return array{phone_display: string, phone_e164: string, whatsapp_e164: string, email: string}|null
     */
    private function fallback(): ?array
    {
        $contact = [];

        foreach (['phone_display', 'phone_e164', 'whatsapp_e164', 'email'] as $key) {
            $contact[$key] = (string) config('maintenance.fallback_contact.'.$key, '');
        }

        return in_array('', $contact, true) ? null : $contact;
    }
}
