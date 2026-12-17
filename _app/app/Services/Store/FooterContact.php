<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Settings\ContactSettings;

/**
 * The ways to reach the shop that the contact column of the footer lists, in this order: phone, WhatsApp, e-mail, live support and
 * Telegram. The first three are the shell's own contact links; the last two show only while their address is filled in the settings
 * and is a secure (https) address. Every value is a setting.
 */
final readonly class FooterContact
{
    private const string HTTPS = 'https://';

    /** The channels the contact page lists, two by two: phone beside WhatsApp, e-mail beside live support. */
    private const array PAGE_CHANNELS = ['phone', 'whatsapp', 'email', 'live_chat'];

    public function __construct(private ShellContact $shell, private ContactSettings $contact) {}

    /**
     * @return list<array{key: string, icon: string, value: string, url: string}>
     */
    public function channels(): array
    {
        $icons = ['phone' => 'phone', 'whatsapp' => 'chat-bubble-left-ellipsis', 'email' => 'envelope'];
        $channels = [];

        foreach ($this->shell->links() as $link) {
            // The WhatsApp row names the line itself (its label is the visible text).
            $value = $link['key'] === 'whatsapp' ? (string) __('store.footer_contact.whatsapp_action') : $link['label'];
            $channels[] = ['key' => $link['key'], 'icon' => $icons[$link['key']] ?? 'phone', 'value' => $value, 'url' => $link['url']];
        }

        if ($this->secure($this->contact->live_chat_url)) {
            $channels[] = ['key' => 'live_chat', 'icon' => 'chat-bubble-left-right', 'value' => (string) __('store.footer_contact.chat_action'), 'url' => (string) $this->contact->live_chat_url];
        }

        if ($this->secure($this->contact->telegram_url)) {
            $channels[] = ['key' => 'telegram', 'icon' => 'paper-airplane', 'value' => substr((string) $this->contact->telegram_url, strlen(self::HTTPS)), 'url' => (string) $this->contact->telegram_url];
        }

        return $channels;
    }

    /**
     * The channels of the contact page (spec 098): phone, WhatsApp, e-mail and live support, the same values and addresses as the
     * footer so the two never say different things; Telegram stays in the footer.
     *
     * @return list<array{key: string, icon: string, value: string, url: string}>
     */
    public function pageChannels(): array
    {
        return array_values(array_filter($this->channels(), static fn (array $channel): bool => in_array($channel['key'], self::PAGE_CHANNELS, true)));
    }

    private function secure(?string $address): bool
    {
        return is_string($address) && str_starts_with($address, self::HTTPS) && strlen($address) > strlen(self::HTTPS);
    }
}
