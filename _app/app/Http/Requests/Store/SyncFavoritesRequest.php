<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Services\Favorites\FavoriteService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The favourites a browser kept before the member signed in.
 */
final class SyncFavoritesRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'products' => ['present', 'array', 'max:'.FavoriteService::LIMIT],
            'products.*' => ['string', 'size:26'],
        ];
    }
}
