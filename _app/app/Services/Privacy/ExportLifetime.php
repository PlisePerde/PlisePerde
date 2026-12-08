<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Settings\LegalSettings;

/**
 * How long a personal data export and its link live (KVG-21): the panel setting `legal.export_link_ttl_hours`.
 */
final readonly class ExportLifetime
{
    public function __construct(private LegalSettings $settings) {}

    public function hours(): int
    {
        return max(1, $this->settings->export_link_ttl_hours);
    }
}
