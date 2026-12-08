<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Routing\StorePages;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\RouteAlternates;
use App\Services\Store\ShellContact;
use App\Settings\ContactSettings;
use Illuminate\Contracts\View\View;

/**
 * The contact page at /iletisim/ (page-map.md §3): the ways to reach the shop, its location and hours, and the LocalBusiness
 * structured data. All values are contact settings.
 */
final readonly class ContactController
{
    public function __invoke(ShellContact $contact, JsonLdBuilder $jsonLd, RouteAlternates $routes, StorePages $pages, ContactSettings $settings): View
    {
        $locale = app()->getLocale();
        $title = (string) __('contact_page.title');
        $url = $routes->canonical('contact', $locale);
        $trail = $jsonLd->trail($locale, $title, $url);

        return view('store.contact', [
            'title' => $title,
            'canonical' => $url,
            'alternates' => $routes->all('contact'),
            'links' => $contact->links(),
            'appointmentUrl' => $pages->url('appointment.request'),
            // A language without a text shows no such part; it never borrows another language's words (AYR-15, SET-09).
            'info' => $settings->showroom_info[$locale] ?? null,
            // SEO-02-0326: a ContactPage that carries the full local business.
            'jsonLd' => $jsonLd->page($title, (string) __('contact_page.intro'), $url, $locale, $trail, contact: true),
            'breadcrumbs' => $jsonLd->crumbs($trail),
        ]);
    }
}
