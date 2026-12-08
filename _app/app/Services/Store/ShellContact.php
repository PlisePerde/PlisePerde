<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Messaging\WhatsAppChatLink;
use App\Settings\ContactSettings;

/**
 * The ways to reach the shop that the footer and the hamburger drawer show in the same order on every page (accessibility.md,
 * consistent help); every value is a setting, empty ones are left out.
 */
final readonly class ShellContact
{
    public function __construct(private ContactSettings $contact, private WhatsAppChatLink $whatsapp) {}

    /**
     * @return list<array{key: string, label: string, url: string}>
     */
    public function links(): array
    {
        $links = [];

        if (filled($this->contact->phone_e164)) {
            $links[] = ['key' => 'phone', 'label' => $this->contact->phone_display, 'url' => 'tel:'.$this->contact->phone_e164];
        }

        if (filled($this->contact->whatsapp_e164)) {
            $links[] = ['key' => 'whatsapp', 'label' => (string) __('product_page.shell.whatsapp'), 'url' => $this->whatsapp->to($this->contact->whatsapp_e164)];
        }

        if (filled($this->contact->email)) {
            $links[] = ['key' => 'email', 'label' => $this->contact->email, 'url' => 'mailto:'.$this->contact->email];
        }

        return $links;
    }
}
