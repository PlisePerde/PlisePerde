<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Models\Province;
use App\Services\Services\AppointmentSettings;
use App\Services\Services\ServiceArea;
use App\Services\Store\HtmlSitemap;
use App\Services\Store\ShellContact;
use App\Services\Store\ShopLocation;
use App\Settings\ContactSettings;

/**
 * The Markdown mirrors of the fixed storefront pages that are made of settings and a form: the contact page, the measurement and
 * appointment request. Every line is a setting or the page's own text in the mirror's language (AI-01);
 * the forms themselves can only be filled on the web page, so the mirror says what they ask and where they are.
 */
final readonly class StorePageMirror
{
    public function __construct(
        private MirrorRenderer $renderer,
        private ShellContact $channels,
        private ShopLocation $location,
        private ServiceArea $area,
        private AppointmentSettings $appointments,
        private HtmlSitemap $sitemap,
    ) {}

    public function contact(string $locale, string $canonical, string $appointmentUrl): string
    {
        return $this->renderer->inLocale($locale, function () use ($locale, $canonical, $appointmentUrl): string {
            $info = trim((string) (app(ContactSettings::class)->showroom_info[$locale] ?? ''));
            $place = [(string) __('mirror_pages.address').': '.$this->location->address()];
            $hours = [];

            if ($this->location->mapShareUrl() !== '') {
                $place[] = (string) __('mirror_pages.map').': '.$this->location->mapShareUrl();
            }

            foreach ($this->location->weeklyHours($locale) as $day => $range) {
                $hours[] = (string) __('store.showroom.days.'.$day).': '.($range === '' ? (string) __('store.showroom.closed') : $range);
            }

            foreach ($this->location->specialDays($locale) as $special) {
                $hours[] = $special['date'].': '.($special['hours'] === '' ? (string) __('store.showroom.closed') : $special['hours']);
            }

            $notice = $this->location->holidayNotice($locale);

            return $this->renderer->render('sections', $locale, [
                'title' => (string) __('contact_page.title'),
                'summary' => (string) __('contact_page.intro'),
                'canonical' => $canonical,
                'facts' => [],
                'sections' => SectionList::of([
                    [(string) __('mirror_pages.reach_us'), null, array_map(fn (array $link): string => (string) __('contact_page.channels.'.$link['key']).': ['.$link['label'].']('.$link['url'].')', $this->channels->links())],
                    [(string) __('mirror_pages.visit_us'), $info === '' ? null : $info, $place],
                    [(string) __('mirror_pages.hours'), $notice, $hours],
                    $this->serviceArea(),
                    [(string) __('mirror_pages.visit_booking'), (string) __('mirror_pages.visit_booking_text'), ['['.(string) __('mirror_pages.appointment_page').']('.$appointmentUrl.')']],
                ]),
                'withContact' => true,
            ]);
        });
    }

    public function appointment(string $locale, string $canonical): string
    {
        return $this->renderer->inLocale($locale, function () use ($locale, $canonical): string {
            $kinds = [];

            foreach (config()->array('appointments.public_kinds') as $kind) {
                if ($this->appointments->kindEnabled((string) $kind)) {
                    $kinds[] = (string) __('mirror_pages.visit_kind_line', ['kind' => (string) __('mail.appointment.kind.'.$kind), 'minutes' => $this->appointments->slotMinutes((string) $kind)]);
                }
            }

            $parts = [];

            foreach (config()->array('appointments.slot_ranges') as $slot => $range) {
                $parts[] = (string) __('store.appointment.slots.'.$slot).': '.$range[0].'–'.$range[1];
            }

            return $this->renderer->render('sections', $locale, [
                'title' => (string) __('store.appointment.title'),
                'summary' => (string) __('store.appointment.intro'),
                'canonical' => $canonical,
                'facts' => [],
                'sections' => SectionList::of([
                    [(string) __('mirror_pages.visit_kinds'), null, $kinds],
                    [(string) __('mirror_pages.how_to_book'), null, array_map(strval(...), (array) __('mirror_pages.book_steps'))],
                    [(string) __('mirror_pages.day_parts'), null, $parts],
                    [(string) __('mirror_pages.timing'), null, [
                        (string) __('mirror_pages.timing_lead', ['count' => $this->appointments->leadDays()]),
                        (string) __('mirror_pages.timing_horizon', ['count' => $this->appointments->horizonDays()]),
                        (string) __('mirror_pages.timing_cancel', ['count' => $this->appointments->cancelCutoffHours()]),
                    ]],
                    $this->serviceArea(),
                ]),
                'withContact' => true,
            ]);
        });
    }

    /**
     * A public helper page without personal data (the cart, the search, the favourites …): what it is for and what a visitor can do
     * there, never anything of the visitor's own. The note that crawlers must not index it is left out of an indexable one (ADR-0838).
     *
     * @param  list<array{string, string}>  $related  label and address of the pages it links
     * @param  list<array{0: string|null, 1: string|null, 2: list<string>}>  $content  sections the page itself shows, placed before its actions
     */
    public function utility(string $id, string $locale, string $canonical, array $related, array $content = [], bool $indexable = false): string
    {
        return $this->renderer->inLocale($locale, function () use ($id, $locale, $canonical, $related, $content, $indexable): string {
            $lines = array_map(strval(...), (array) __('mirror_utility.'.$id.'.lines'));
            $purpose = array_shift($lines);

            return $this->renderer->render('sections', $locale, [
                'title' => (string) __('mirror_utility.'.$id.'.title'),
                'summary' => $purpose,
                'canonical' => $canonical,
                'facts' => [],
                'sections' => SectionList::of(array_values(array_filter([
                    ...$content,
                    [(string) __('mirror_pages.utility_actions'), null, $lines],
                    [(string) __('mirror_pages.utility_related'), null, array_map(static fn (array $link): string => '['.$link[0].']('.$link[1].')', $related)],
                    $indexable ? null : [null, (string) __('mirror_pages.utility_note'), []],
                ]))),
                'withContact' => true,
            ]);
        });
    }

    /**
     * @param  \Closure(string): string  $linkTo  the address a path of the site links to in the mirror
     */
    public function siteMap(string $locale, string $canonical, \Closure $linkTo): string
    {
        return $this->renderer->inLocale($locale, function () use ($locale, $canonical, $linkTo): string {
            $parts = [];
            $count = 0;

            foreach ($this->sitemap->sections($locale) as $key => $links) {
                $count += count($links);
                $parts[] = [(string) __('layout.sitemap.'.$key), null, array_map(static fn (array $link): string => '['.$link['label'].']('.$linkTo($link['url']).')', $links)];
            }

            return $this->renderer->render('sections', $locale, [
                'title' => (string) __('layout.sitemap.title'),
                'summary' => (string) __('layout.sitemap.intro').' '.(string) __('mirror_pages.sitemap_note'),
                'canonical' => $canonical,
                'facts' => [(string) __('mirror_pages.page_count') => (string) $count],
                'sections' => SectionList::of($parts),
                'withContact' => true,
            ]);
        });
    }

    /**
     * @return array{0: string, 1: string|null, 2: list<string>}
     */
    private function serviceArea(): array
    {
        $names = array_map(static fn (Province $province): string => (string) $province->name, $this->area->provinces());

        return [(string) __('mirror_pages.service_area'), null, $names];
    }
}
