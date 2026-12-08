<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Models\Menu;
use App\Services\Content\LinkTarget;
use App\Settings\IntegrationSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The first content of the strip above the header (spec 066, ADR-0745): two menu items per language and the social profiles,
 * all leading to the placeholder until the panel gets the real addresses. It runs once: where any top bar menu exists, what
 * the shop made of it is never touched again.
 */
final class TopBarSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const array LABELS = [
        'tr' => ['Kurumsal', 'Hizmetlerimiz'],
        'en' => ['Company', 'Our Services'],
        'de' => ['Unternehmen', 'Unsere Leistungen'],
        'fr' => ['Entreprise', 'Nos services'],
        'nl' => ['Bedrijf', 'Onze diensten'],
    ];

    private const array NETWORKS = ['facebook', 'instagram', 'youtube', 'pinterest', 'linkedin'];

    public function run(): void
    {
        if (Menu::query()->where('location_key', MenuLocation::TopBar)->exists()) {
            return;
        }

        foreach (DB::table('locales')->whereIn('code', array_keys(self::LABELS))->pluck('code') as $locale) {
            $menu = Menu::query()->create(['location_key' => MenuLocation::TopBar, 'locale' => (string) $locale]);

            foreach (self::LABELS[(string) $locale] as $position => $label) {
                $menu->items()->create(['label' => $label, 'link_kind' => MenuLinkKind::Url, 'url' => LinkTarget::PLACEHOLDER, 'sort_order' => $position]);
            }
        }

        $settings = app(IntegrationSettings::class);

        if ($settings->social_profiles === []) {
            $settings->social_profiles = array_fill_keys(self::NETWORKS, LinkTarget::PLACEHOLDER);
            $settings->save();
        }
    }
}
