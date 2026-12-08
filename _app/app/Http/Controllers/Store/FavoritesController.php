<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Http\Requests\Store\ListFavoritesRequest;
use App\Http\Requests\Store\SyncFavoritesRequest;
use App\Http\Requests\Store\ToggleFavoriteRequest;
use App\Services\Favorites\FavoriteService;
use App\Services\Localization\Locales;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Technical JSON endpoints behind the favourite buttons and /favoriler/ (no trailing slash: not pages). Toggle and sync
 * need a signed-in member; the list answers for guests with the ids their browser sends, nothing else.
 */
final readonly class FavoritesController
{
    public function __construct(private FavoriteService $favorites, private Locales $locales) {}

    public function toggle(ToggleFavoriteRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, Response::HTTP_UNAUTHORIZED);

        $validated = $request->validated();

        return response()->json(['favorite' => $this->favorites->toggle((int) $user->getKey(), $validated['product'])]);
    }

    public function sync(SyncFavoritesRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, Response::HTTP_UNAUTHORIZED);

        $validated = $request->validated();

        return response()->json(['favorites' => $this->favorites->merge((int) $user->getKey(), array_values($validated['products']))]);
    }

    public function list(ListFavoritesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $locale = isset($validated['locale']) && $this->locales->isActive($validated['locale']) ? $validated['locale'] : app()->getLocale();

        return response()->json(['cards' => $this->favorites->cards(array_values($validated['products']), $locale)]);
    }
}
