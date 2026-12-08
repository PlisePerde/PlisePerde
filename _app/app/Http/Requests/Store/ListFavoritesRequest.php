<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Services\Favorites\FavoriteService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The product ids a visitor's browser asks cards for.
 */
final class ListFavoritesRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'products' => ['present', 'array', 'max:'.FavoriteService::LIMIT],
            'products.*' => ['string', 'size:26'],
            'locale' => ['nullable', 'string', 'size:2'],
        ];
    }
}
