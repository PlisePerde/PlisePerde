<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Routing\StorePages;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\RouteAlternates;
use App\Services\Store\FooterContact;
use App\Services\Store\OpeningHoursText;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;

/**
 * The contact page at /iletisim/ (page-map.md §3, spec 098): the channels two by two and the week's hours beside the form, the
 * address and the map below, and the LocalBusiness structured data. All values are contact settings.
 */
final readonly class ContactController
{
    public function __invoke(FooterContact $contact, OpeningHoursText $hours, JsonLdBuilder $jsonLd, RouteAlternates $routes, StorePages $pages, ContactSettings $settings, GeneralSettings $general): View
    {
        $locale = app()->getLocale();
        $title = (string) __('contact_page.title');
        $url = $routes->canonical('contact', $locale);
        $trail = $jsonLd->trail($locale, $title, $url);

        return view('store.contact', [
            'title' => $title,
            'canonical' => $url,
            'alternates' => $routes->all('contact'),
            'channels' => $contact->pageChannels(),
            // The whole week is drawn on the server; the browser only marks today and the open or closed line (footer-hours.js).
            'week' => $hours->week($locale),
            'openingHours' => $settings->opening_hours,
            'timezone' => $general->timezone,
            'appointmentUrl' => $pages->url('appointment.request'),
            // A language without a text shows no such part; it never borrows another language's words (AYR-15, SET-09).
            'info' => $settings->showroom_info[$locale] ?? null,
            // SEO-02-0326: a ContactPage that carries the full local business.
            'jsonLd' => $jsonLd->page($title, (string) __('contact_page.intro'), $url, $locale, $trail, contact: true),
            'breadcrumbs' => $jsonLd->crumbs($trail),
        ]);
    }
}
