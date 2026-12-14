<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Slug;
use App\Services\Content\LinkTarget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The first footer group, "Ürünlerimiz": its heading and one link to each product category, in every language. A language whose footer
 * menu already holds links is left alone, so the editor's own menu is never overwritten and a repeat is harmless.
 */
final class FooterProductsGroupSeeder extends Seeder
{
    /** @var array<string, string> the heading of the group per language */
    public const array HEADINGS = ['tr' => 'Ürünlerimiz', 'en' => 'Our Products', 'de' => 'Unsere Produkte', 'fr' => 'Nos produits', 'nl' => 'Onze producten'];

    /** @var list<string> the Turkish addresses of the categories, in the order the footer lists them */
    public const array CATEGORY_SLUGS = ['duz-plise-perde', 'blackout-plise-perde', 'gece-gunduz-plise-perde', 'cam-balkon-plise-perde', 'honeycomb-plise-perde', 'duet-plise-perde', 'plise-perde-yedek-parca'];

    public function run(): void
    {
        $categoryIds = [];

        foreach (self::CATEGORY_SLUGS as $slug) {
            $id = Slug::query()->where('locale', 'tr')->where('slug', $slug)->value('category_id');

            if ($id !== null) {
                $categoryIds[] = (int) $id;
            }
        }

        if ($categoryIds === []) {
            return;
        }

        foreach (self::HEADINGS as $locale => $heading) {
            if (! DB::table('locales')->where('code', $locale)->exists()) {
                continue;
            }

            $menu = Menu::query()->firstOrCreate(['location_key' => MenuLocation::FooterPrimary, 'locale' => $locale]);

            if (MenuItem::query()->where('menu_id', $menu->id)->exists()) {
                continue;
            }

            $parent = MenuItem::query()->create(['menu_id' => $menu->id, 'label' => $heading, 'link_kind' => MenuLinkKind::Url, 'url' => LinkTarget::PLACEHOLDER, 'opens_new_tab' => false, 'sort_order' => 0]);

            foreach ($categoryIds as $order => $categoryId) {
                $name = DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale)->value('name');
                $name = $locale === 'tr' && $name === 'Cam Balkon' ? 'Cam Balkon Plise Perde' : $name;

                if (is_string($name) && $name !== '') {
                    MenuItem::query()->create(['menu_id' => $menu->id, 'parent_id' => $parent->id, 'label' => mb_substr($name, 0, 100), 'link_kind' => MenuLinkKind::Category, 'category_id' => $categoryId, 'opens_new_tab' => false, 'sort_order' => $order]);
                }
            }
        }
    }
}
