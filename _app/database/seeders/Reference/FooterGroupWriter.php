<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\Content\LinkTarget;
use Illuminate\Support\Facades\DB;

/**
 * Adds one group (a heading with its links) to a footer menu of a language, by default the primary one. A group whose heading is already in the
 * menu is left alone, so the editor's own changes survive and a repeat is harmless.
 */
final class FooterGroupWriter
{
    /**
     * @param  array{kind: MenuLinkKind, target: int|string}|null  $headingTarget  where the heading leads; null keeps it plain text
     * @param  list<array{label: string, kind: MenuLinkKind, target: int|string}>  $links
     * @param  int|null  $position  the place among the groups; null puts the group last
     */
    public function write(string $locale, string $heading, ?array $headingTarget, array $links, ?int $position = null, MenuLocation $location = MenuLocation::FooterPrimary): void
    {
        if (! DB::table('locales')->where('code', $locale)->exists()) {
            return;
        }

        $menu = Menu::query()->firstOrCreate(['location_key' => $location, 'locale' => $locale]);

        if (MenuItem::query()->where('menu_id', $menu->id)->whereNull('parent_id')->where('label', $heading)->exists()) {
            return;
        }

        $parent = $this->store(
            ['menu_id' => $menu->id, 'label' => mb_substr($heading, 0, 100), 'opens_new_tab' => false, 'sort_order' => $position ?? $this->nextOrder($menu)]
            + $this->target($headingTarget ?? ['kind' => MenuLinkKind::Url, 'target' => LinkTarget::PLACEHOLDER]),
        );

        foreach ($links as $order => $link) {
            $this->store(
                ['menu_id' => $menu->id, 'parent_id' => $parent->id, 'label' => mb_substr($link['label'], 0, 100), 'opens_new_tab' => false, 'sort_order' => $order]
                + $this->target($link),
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function store(array $attributes): MenuItem
    {
        $item = new MenuItem;
        $item->forceFill($attributes)->save();

        return $item;
    }

    private function nextOrder(Menu $menu): int
    {
        $last = MenuItem::query()->where('menu_id', $menu->id)->whereNull('parent_id')->max('sort_order');

        return $last === null ? 0 : (int) $last + 1;
    }

    /**
     * @param  array{kind: MenuLinkKind, target: int|string}  $link
     * @return array<string, mixed>
     */
    private function target(array $link): array
    {
        return ['link_kind' => $link['kind'], $link['kind']->column() => $link['target']];
    }
}
