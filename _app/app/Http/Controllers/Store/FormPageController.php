<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\RouteAlternates;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The form pages that the shop defines in code (measuring appointment, dealer application): each is a plain web page with a
 * breadcrumb trail and its structured data, and a form below the words. The view and language keys come from `config/store_pages.php`.
 */
final readonly class FormPageController
{
    public function __invoke(Request $request, JsonLdBuilder $jsonLd, RouteAlternates $routes): View
    {
        $key = (string) $request->route()?->defaults['formPage'];
        /** @var array{view: view-string, lang: string} $form */
        $form = config()->array('store_pages.pages')[$key]['form'];
        $locale = app()->getLocale();
        $title = (string) __($form['lang'].'.title');
        $url = $routes->canonical($key, $locale);
        $trail = $jsonLd->trail($locale, $title, $url);

        return view($form['view'], [
            'title' => $title,
            'canonical' => $url,
            'alternates' => $routes->all($key),
            'jsonLd' => $jsonLd->page($title, (string) __($form['lang'].'.intro'), $url, $locale, $trail),
            'breadcrumbs' => $jsonLd->crumbs($trail),
        ]);
    }
}
