<?php

declare(strict_types=1);

namespace App\Services\Errors;

use App\Services\Routing\AdminPath;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Upgrades the plain error page to one with the storefront header and footer. The plain page is always rendered first, so an
 * error page exists even when the storefront layout cannot be built (the database being the usual reason, ERR-03); the upgrade
 * runs outside any view, so a failing layout cannot leave half-open components behind. A failing address under the admin
 * path never gets the storefront look: it gets the panel's own centred page (also for 500), and keeps the plain page only if
 * even that cannot be built.
 */
final readonly class StorefrontErrorPage
{
    /**
     * Codes that do not come from a broken backend; 500 and 503 always keep the plain page.
     */
    private const array CODES = [400, 401, 403, 404, 405, 408, 410, 413, 414, 419, 422, 429];

    private const int SERVER_ERROR = 500;

    public function __construct(private Factory $views, private AdminPath $adminPath) {}

    public function upgrade(Response $response, Throwable $exception, Request $request): Response
    {
        $code = $response->getStatusCode();
        $isServerError = $code === self::SERVER_ERROR && ! config()->boolean('app.debug');

        if ((! $isServerError && ! in_array($code, self::CODES, true)) || $request->expectsJson() || $request->is('api/*')) {
            return $response;
        }

        $bufferLevel = ob_get_level();

        try {
            $inPanel = $request->is(trim($this->adminPath->current(), '/'), trim($this->adminPath->current(), '/').'/*');

            if ($isServerError && ! $inPanel) {
                return $response;
            }

            $response->setContent($this->views->make($inPanel ? 'filament.errors.admin' : 'errors.storefront', ['code' => $code, 'exception' => $exception])->render());
        } catch (Throwable) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
        }

        return $response;
    }
}
