<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Pwa\PwaSplash;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * One launch picture of the installed app (ADR-0766). The address carries the version, so a matching picture is kept for good.
 */
final readonly class SplashScreenController
{
    public function __construct(private PwaSplash $splash) {}

    public function __invoke(Request $request, string $width, string $height): Response
    {
        $png = $this->splash->picture((int) $width, (int) $height);
        abort_if($png === '', 404);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => $request->query('v') === $this->splash->version() ? 'public, max-age=31536000, immutable' : 'no-cache',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
