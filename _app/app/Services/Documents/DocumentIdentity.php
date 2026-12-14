<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Services\Appearance\BrandColour;
use App\Services\Settings\RasterLogo;
use App\Services\Store\OpeningHoursText;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\LegalSettings;
use Illuminate\Support\Facades\Storage;

/**
 * Brand, business and commercial blocks of the documents (documents.md §2, DOK-17), read from the settings only. A missing
 * logo prints the brand name alone; an empty setting prints nothing.
 */
final readonly class DocumentIdentity
{
    private const string LOGO_DISK = 'public';

    /** The raster formats DomPDF draws; an SVG logo is left to the brand name. */
    private const array LOGO_TYPES = ['image/png', 'image/jpeg', 'image/gif'];

    public function __construct(private GeneralSettings $general, private ContactSettings $contact, private LegalSettings $legal, private OpeningHoursText $hours) {}

    /**
     * @return array{name: string, logo: string|null, color: string, url: string, business: list<string>, commercial: list<string>}
     */
    public function for(string $locale): array
    {
        return [
            'name' => $this->general->brand_name,
            'logo' => $this->logo(),
            'color' => app(BrandColour::class)->primary(),
            'url' => $this->general->site_url,
            'business' => $this->business($locale),
            'commercial' => $this->commercial($locale),
        ];
    }

    private function logo(): ?string
    {
        $path = app(RasterLogo::class)->path();
        $disk = Storage::disk(self::LOGO_DISK);

        if ($path === null || $path === '' || ! $disk->exists($path)) {
            return null;
        }

        $type = (string) $disk->mimeType($path);

        return in_array($type, self::LOGO_TYPES, true) ? 'data:'.$type.';base64,'.base64_encode((string) $disk->get($path)) : null;
    }

    /**
     * The return address of a parcel: the business address and phone, without e-mail or opening hours.
     *
     * @return list<string>
     */
    public function sender(): array
    {
        return array_values(array_filter([$this->address(), $this->contact->phone_display]));
    }

    private function address(): string
    {
        return implode(', ', array_filter([$this->contact->address_neighbourhood, $this->contact->address_street, $this->contact->address_postal_code, trim($this->contact->address_district.' / '.$this->contact->address_city, ' /')]));
    }

    /**
     * @return list<string>
     */
    private function business(string $locale): array
    {
        $address = $this->address();
        $reach = implode(' · ', array_filter([$this->contact->phone_display, $this->contact->email]));
        $hours = implode(' · ', $this->hours->lines($locale));

        return array_values(array_filter([$address, $reach, $hours]));
    }

    /**
     * @return list<string>
     */
    private function commercial(string $locale): array
    {
        $values = [
            'title' => $this->legal->company_title,
            'tax_office' => $this->legal->tax_office,
            'tax_number' => $this->legal->tax_number,
            'mersis' => $this->legal->mersis_number,
            'trade_registry' => $this->legal->trade_registry_number,
            'chamber' => $this->legal->chamber_name[$locale] ?? null,
            'kep' => $this->legal->kep_address,
        ];
        $lines = [];

        foreach ($values as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $lines[] = __('documents_blocks.commercial.'.$key, ['value' => $value], $locale);
            }
        }

        return $lines;
    }
}
