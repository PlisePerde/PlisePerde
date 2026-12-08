<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use Illuminate\Http\Response;

/**
 * The ownership file IndexNow asks for at /{key}.txt (SR-20): 200 with the key only when the requested name is exactly the
 * configured key, 404 otherwise; with no key configured every name is 404. No file lives under public/.
 */
final class IndexNowKeyController
{
    public function __invoke(string $key): Response
    {
        $configured = config()->string('seo.indexnow.key');
        abort_unless($configured !== '' && hash_equals($configured, $key), 404);

        return response($configured, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
