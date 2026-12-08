<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Support\Facades\Vite;

/**
 * While the Vite dev server runs (`public/hot` exists) the page loads scripts, styles and fonts from it and keeps a socket open for
 * hot reload, so its origin joins the policy. Without that file, which a live build never has, this adds nothing.
 */
final class ViteDevCspSources
{
    /**
     * @return array<string, list<string>>
     */
    public function sources(): array
    {
        if (! Vite::isRunningHot()) {
            return [];
        }

        $origin = trim((string) file_get_contents(Vite::hotFile()));
        $socket = preg_replace('#^http#', 'ws', $origin);

        if ($origin === '' || $socket === null) {
            return [];
        }

        return [
            'script-src' => [$origin],
            'style-src' => [$origin],
            'font-src' => [$origin],
            'img-src' => [$origin],
            'connect-src' => [$origin, $socket],
        ];
    }
}
