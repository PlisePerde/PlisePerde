<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Store\HomeContent;
use App\Services\Store\HomePageData;
use Illuminate\Contracts\View\View;

/**
 * Home page: brand hero, published root categories, how ordering works.
 */
final readonly class HomeController
{
    public function __invoke(HomeContent $content, HomePageData $page): View
    {
        $locale = app()->getLocale();

        return view('store.home', $page->for($locale, $content->blocks($locale)));
    }
}
