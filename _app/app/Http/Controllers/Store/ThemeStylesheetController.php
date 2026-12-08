<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Appearance\BrandColour;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The shades of the brand colour chosen in the panel (ADR-0765). The address carries the version of the shades, so the file
 * may be kept for good; an address with another version is answered but not kept.
 */
final readonly class ThemeStylesheetController
{
    public function __construct(private BrandColour $colour) {}

    public function __invoke(Request $request): Response
    {
        $kept = $request->query('v') === $this->colour->version();

        return response($this->colour->stylesheet(), 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => $kept ? 'public, max-age=31536000, immutable' : 'no-cache',
        ]);
    }
}
