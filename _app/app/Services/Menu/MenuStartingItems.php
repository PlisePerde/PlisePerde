<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Services\Content\LinkTarget;
use App\Services\Store\FooterPageLinks;
use App\Services\Store\StoreMenu;
use Illuminate\Support\Facades\App;

/**
 * What the shop shows in a place whose menu nobody has saved yet, as editor rows (spec 068): the menu screen opens with it,
 * so the visible links can be changed there. Nothing is stored until the editor changes a row and saves; an untouched place
 * keeps following the categories and pages by itself.
 */
final readonly class MenuStartingItems
{
    public function __construct(private StoreMenu $categories, private FooterPageLinks $footer) {}

    /**
     * The top bar has no built-in links, and the phone tab bar offers a category sheet that a menu row cannot express: both
     * start empty. The built-in footer is one column of pages, shown in the first footer group.
     *
     * @return list<array<string, mixed>>
     */
    public function for(MenuLocation $location, string $locale): array
    {
        return match ($location) {
            MenuLocation::Header => $this->header($locale),
            MenuLocation::FooterPrimary => $this->footer($locale),
            default => [],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function header(string $locale): array
    {
        return $this->in($locale, fn (): array => array_map(
            static fn (array $category): array => self::row($category['name'], MenuLinkKind::Category, $category['id']) + ['children' => []],
            $this->categories->categories(config()->integer('menus.header_category_limit')),
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function footer(string $locale): array
    {
        $links = [];

        foreach (FooterPageLinks::FIXED as $key => $title) {
            $links[] = self::row((string) trans($title, [], $locale), MenuLinkKind::Route, $key);
        }

        foreach ($this->footer->companyPages($locale) as $page) {
            $links[] = self::row((string) $page->title, MenuLinkKind::Page, (int) $page->id);
        }

        return [self::row((string) trans('seo.footer_pages', [], $locale), MenuLinkKind::Url, LinkTarget::PLACEHOLDER) + ['children' => $links]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(string $label, MenuLinkKind $kind, int|string $target): array
    {
        return ['label' => mb_substr($label, 0, 100), 'link_kind' => $kind->value, $kind->column() => $target, 'opens_new_tab' => false];
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $read
     * @return T
     */
    private function in(string $locale, \Closure $read): mixed
    {
        $current = App::getLocale();
        App::setLocale($locale);

        try {
            return $read();
        } finally {
            App::setLocale($current);
        }
    }
}
