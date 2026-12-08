<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Services\Localization\Locales;
use App\Services\Pwa\PwaIcons;
use App\Services\Seo\OfferPolicies;
use App\Services\Seo\StoreHead;
use App\Services\Store\SocialProfiles;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\LegalSettings;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The `Organization` node (SD-20, SD-25). Every value comes from the settings; a value that is not set is left out, never guessed.
 * Shop reviews are never written on it (SD-16).
 */
final readonly class OrganizationNode
{
    /** The smallest logo Google accepts (SD-20). */
    private const int LOGO_MIN_SIDE = 112;

    public function __construct(
        private SchemaContext $context,
        private GeneralSettings $general,
        private ContactSettings $contact,
        private LegalSettings $legal,
        private SocialProfiles $profiles,
        private Locales $locales,
        private StoreHead $head,
        private PwaIcons $icons,
        private OfferPolicies $policies,
    ) {}

    /**
     * @param  bool  $withShipping  the home page also states the shop-wide shipping terms (ADR-0753)
     * @return array<string, mixed>
     */
    public function toArray(bool $withShipping = false): array
    {
        $sameAs = $this->profiles->urls();
        $contactPoint = array_filter([
            '@type' => 'ContactPoint',
            'telephone' => $this->contact->phone_e164,
            'email' => $this->contact->email,
            'contactType' => 'customer service',
            'availableLanguage' => array_values($this->locales->active()->pluck('language_tag')->all()),
        ], static fn (mixed $value): bool => ! in_array($value, ['', null, []], true));

        return array_filter([
            '@type' => 'Organization',
            '@id' => $this->context->organizationId(),
            'name' => $this->general->brand_name,
            'legalName' => trim((string) $this->legal->company_title),
            'url' => $this->general->site_url,
            'logo' => $this->logo(),
            'hasShippingService' => $withShipping ? $this->policies->shippingService((string) __('listing.shipping_service')) : null,
            'sameAs' => $sameAs,
            'contactPoint' => isset($contactPoint['telephone']) || isset($contactPoint['email']) ? $contactPoint : null,
            'taxID' => $this->legal->show_tax_id_in_schema ? trim((string) $this->legal->tax_number) : null,
        ], static fn (mixed $value): bool => ! in_array($value, ['', null, []], true));
    }

    /**
     * The logo as an `ImageObject` with its real size: the uploaded logo, otherwise the shop's app icon (made from the
     * uploaded icon, or its own mark while none is uploaded). A raster smaller than Google's minimum is passed over.
     *
     * @return array<string, mixed>|null
     */
    private function logo(): ?array
    {
        $uploaded = $this->image((string) $this->general->logo, $this->head->brandFileUrl($this->general->logo));

        if ($uploaded !== null) {
            return $uploaded;
        }

        $icon = $this->icons->largestSrc();

        return $icon === null ? null : $this->image((string) parse_url($icon, PHP_URL_PATH), $icon);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function image(string $file, ?string $url): ?array
    {
        if ($url === null) {
            return null;
        }

        $url = str_starts_with($url, 'http') ? $url : $this->context->site().'/'.ltrim($url, '/');
        $size = $this->localSize($file);

        if ($size !== null && min($size) < self::LOGO_MIN_SIDE) {
            return null;
        }

        return array_filter(['@type' => 'ImageObject', 'url' => $url, 'width' => $size[0] ?? null, 'height' => $size[1] ?? null], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array{int, int}|null null for a remote or vector file whose size cannot be read here
     */
    private function localSize(string $file): ?array
    {
        $disk = Storage::disk(config()->string('pwa.disk'));
        $path = ltrim((string) preg_replace('#^/?storage/#', '', $file), '/');

        try {
            $info = $disk->exists($path) ? @getimagesizefromstring((string) $disk->get($path)) : false;
        } catch (Throwable) {
            return null;
        }

        return $info === false ? null : [(int) $info[0], (int) $info[1]];
    }
}
