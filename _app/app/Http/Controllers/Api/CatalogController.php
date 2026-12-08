<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Api\OpenApiDocument;
use App\Services\Api\PublicCatalog;
use App\Services\Localization\Locales;
use App\Settings\GeneralSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The read-only catalogue API under /api/v1 and its discovery file (API-01, API-02, API-06, API-07).
 */
final readonly class CatalogController
{
    public function __construct(private PublicCatalog $catalog, private Locales $locales) {}

    public function products(Request $request): JsonResponse
    {
        return new JsonResponse($this->catalog->products($this->locale($request), config()->integer('seo.public_api.per_page')));
    }

    public function product(Request $request, string $publicId): JsonResponse
    {
        $locale = $this->locale($request);
        $data = $this->catalog->published($publicId, $locale);

        abort_if($data === null, 404);

        return new JsonResponse(['data' => $data]);
    }

    public function categories(Request $request): JsonResponse
    {
        return new JsonResponse($this->catalog->categories($this->locale($request), config()->integer('seo.public_api.per_page')));
    }

    public function openApi(OpenApiDocument $document): JsonResponse
    {
        return new JsonResponse($document->toArray(), 200, ['Content-Type' => 'application/vnd.oai.openapi+json;version=3.1']);
    }

    /**
     * RFC 9727: where the API and its description live.
     */
    public function apiCatalog(GeneralSettings $general): JsonResponse
    {
        $base = rtrim($general->site_url, '/');

        return new JsonResponse(['linkset' => [[
            'anchor' => $base.'/api/v1/products',
            'service-desc' => [['href' => $base.'/api/v1/openapi.json', 'type' => 'application/vnd.oai.openapi+json;version=3.1']],
        ]]], 200, ['Content-Type' => 'application/linkset+json; profile="https://www.rfc-editor.org/info/rfc9727"']);
    }

    private function locale(Request $request): string
    {
        $asked = $request->query('lang');
        $locale = is_string($asked) && $asked !== '' ? $asked : $this->locales->default()->code;

        abort_unless($this->locales->isActive($locale), 404);
        app()->setLocale($locale);

        return $locale;
    }
}
