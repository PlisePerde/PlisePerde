<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Content\LinkTarget;
use App\Services\Messaging\WhatsAppChatLink;
use App\Settings\ContactSettings;
use App\Settings\IntegrationSettings;

/**
 * The shop's social links: the profiles of `integrations.social_profiles`, the Instagram profile address and the WhatsApp
 * number of the contact settings. The strip above the header and the footer show them all, a profile whose address is not
 * known yet as the placeholder; the `sameAs` list of the organisation gets only real https profile addresses (ADR-0745).
 */
final readonly class SocialProfiles
{
    private const string INSTAGRAM = 'instagram';

    private const string WHATSAPP = 'whatsapp';

    /** @var array<string, string> network key => the name the network writes itself; another key is shown as it is stored; every key listed here has a glyph in `components/store/social-icon.blade.php` */
    private const array NAMES = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest', 'x' => 'X', 'whatsapp' => 'WhatsApp'];

    /**
     * @return array<string, string> network key => the name it writes itself
     */
    public static function networks(): array
    {
        return self::NAMES;
    }

    public function __construct(private IntegrationSettings $integrations, private ContactSettings $contact, private WhatsAppChatLink $whatsapp) {}

    /**
     * @return list<array{network: string, name: string, url: string, icon: bool}>
     */
    public function links(): array
    {
        $profiles = $this->integrations->social_profiles;
        $instagram = (string) $this->integrations->instagram_profile_url;

        if ($instagram !== '' && in_array($profiles[self::INSTAGRAM] ?? null, [null, '', LinkTarget::PLACEHOLDER], true)) {
            $profiles[self::INSTAGRAM] = $instagram;
        }

        if (filled($this->contact->whatsapp_e164)) {
            $profiles[self::WHATSAPP] = $this->whatsapp->to($this->contact->whatsapp_e164);
        }

        $places = array_flip(array_values(array_map(strval(...), array_filter($this->integrations->social_order, is_string(...)))));
        // A network the order does not name keeps its place after the named ones (the sort is stable).
        uksort($profiles, static fn (int|string $a, int|string $b): int => ($places[$a] ?? PHP_INT_MAX) <=> ($places[$b] ?? PHP_INT_MAX));
        $links = [];

        foreach ($profiles as $network => $url) {
            if (is_string($url) && ($url === LinkTarget::PLACEHOLDER || str_starts_with($url, 'https://'))) {
                $links[] = ['network' => (string) $network, 'name' => self::NAMES[$network] ?? (string) $network, 'url' => $url, 'icon' => isset(self::NAMES[$network])];
            }
        }

        return $links;
    }

    /**
     * @return list<string>
     */
    public function urls(): array
    {
        $profiles = array_filter($this->links(), static fn (array $link): bool => $link['network'] !== self::WHATSAPP && $link['url'] !== LinkTarget::PLACEHOLDER);

        return array_values(array_unique(array_column($profiles, 'url')));
    }
}
