<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Services\Localization\Locales;
use App\Services\Pwa\PwaIcons;
use App\Services\Seo\OfferPolicies;
use App\Services\Seo\StoreHead;
use App\Services\Settings\RasterLogo;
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
        private BrandNames $names,
    ) {}

    /**
     * @param  bool  $withShipping  the home page also states the shop-wide shipping terms (ADR-0753)
     * @return array<string, mixed>
     */
    public function toArray(bool $withShipping = false): array
    {
        $owner = $this->owner();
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
            'alternateName' => $this->names->alternates(),
            'legalName' => $this->legalName(),
            'foundingDate' => $this->general->founding_year === null ? null : (string) $this->general->founding_year,
            'url' => $this->general->site_url,
            'logo' => $this->logo(),
            'hasShippingService' => $withShipping ? $this->policies->shippingService((string) __('listing.shipping_service')) : null,
            'sameAs' => [...($owner === null ? $this->profiles->urls() : []), ...$this->names->businessProfile()],
            'contactPoint' => isset($contactPoint['telephone']) || isset($contactPoint['email']) ? $contactPoint : null,
            'taxID' => $this->legal->show_tax_id_in_schema ? trim((string) $this->legal->tax_number) : null,
            'parentOrganization' => $owner,
        ], static fn (mixed $value): bool => ! in_array($value, ['', null, []], true));
    }

    /**
     * The short card the pages other than home, contact and about carry: enough for every `@id` reference on the page to resolve; the full
     * card (contact point, profiles, parent organisation) is stated once, where Google looks for it.
     *
     * @return array<string, mixed>
     */
    public function compact(): array
    {
        return array_filter([
            '@type' => 'Organization',
            '@id' => $this->context->organizationId(),
            'name' => $this->general->brand_name,
            'url' => $this->general->site_url,
            'logo' => $this->logo(),
        ], static fn (mixed $value): bool => ! in_array($value, ['', null, []], true));
    }

    /**
     * The shop's registered name, only when it is a name of its own: a title that merely repeats the brand says nothing new.
     */
    private function legalName(): ?string
    {
        $title = trim((string) $this->legal->company_title);

        return $title === '' || $title === trim($this->general->brand_name) ? null : $title;
    }

    /**
     * The company that owns the shop and makes its products (general.owner_*), as a separate organisation under the shop, so the shop
     * stays the entity the site is about. Left out while its name or address is not set. It carries the social profiles of the
     * settings: they are the owner's accounts, so naming them on the shop would merge two companies into one entity.
     *
     * @return array<string, mixed>|null
     */
    private function owner(): ?array
    {
        $name = trim((string) $this->general->owner_name);
        $url = trim((string) $this->general->owner_url);

        if ($name === '' || ! str_starts_with($url, 'https://')) {
            return null;
        }

        $logo = $this->head->brandFileUrl($this->general->owner_logo_dark);
        $logo = $logo === null ? '' : (str_starts_with($logo, 'http') ? $logo : $this->context->site().'/'.ltrim($logo, '/'));

        return array_filter([
            '@type' => 'Organization', 'name' => $name, 'legalName' => trim((string) $this->general->owner_legal_name), 'url' => $url, 'logo' => $logo,
            'sameAs' => $this->profiles->urls(),
        ], static fn (mixed $value): bool => $value !== '' && $value !== []);
    }

    /**
     * The logo as an `ImageObject` with its real size: the uploaded logo, otherwise the shop's app icon (made from the
     * uploaded icon, or its own mark while none is uploaded). A raster smaller than Google's minimum is passed over.
     *
     * @return array<string, mixed>|null
     */
    private function logo(): ?array
    {
        $raster = app(RasterLogo::class)->path();
        $uploaded = $this->image((string) $raster, $this->head->brandFileUrl($raster));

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
