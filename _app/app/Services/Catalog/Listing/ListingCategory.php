<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Models\Category;
use App\Services\Cache\RequestMemo;

/**
 * The category a listing shows, shared by the controller and the Livewire listing of one request, so the category and its
 * translations are read once.
 */
final readonly class ListingCategory
{
    public function __construct(private RequestMemo $memo) {}

    public function find(int $id): Category
    {
        return $this->memo->remember('listing-category:'.$id, static fn (): Category => Category::query()->findOrFail($id));
    }
}
