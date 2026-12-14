<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Settings\GeneralSettings;

/**
 * The logo for places that cannot show a vector picture: e-mail clients, PDF documents, share images and the
 * structured data Google reads. The shop logo may be an SVG (storefront and panels); then the mail logo, which is
 * a raster picture, stands in for it.
 */
final readonly class RasterLogo
{
    public function __construct(private GeneralSettings $general) {}

    public function path(): ?string
    {
        $logo = $this->general->logo;

        if ($logo !== null && $logo !== '' && ! $this->isVector($logo)) {
            return $logo;
        }

        $mail = $this->general->logo_mail;

        return $mail !== null && $mail !== '' && ! $this->isVector($mail) ? $mail : null;
    }

    private function isVector(string $path): bool
    {
        return str_ends_with(strtolower((string) parse_url($path, PHP_URL_PATH)), '.svg');
    }
}
