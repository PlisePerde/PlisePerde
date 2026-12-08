<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Settings\IntegrationSettings;
use Illuminate\Http\Response;

/**
 * `/ads.txt` (sitemap-robots.md SR-32): served only while `integrations.ads_txt_lines` is filled; 404 otherwise.
 */
final readonly class AdsTxtController
{
    public function __invoke(IntegrationSettings $integrations): Response
    {
        $lines = trim((string) $integrations->ads_txt_lines);

        abort_if($lines === '', 404);

        return response($lines."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
