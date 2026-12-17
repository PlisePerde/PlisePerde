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
 * The first content of the strip above the header (spec 066, ADR-0745; spec 099, ADR-0825): "Hizmetlerimiz" with the five service
 * pages under it, or, while those pages are not there yet, the item alone leading to the placeholder; and the social profiles. It
 * runs once: where any top bar menu exists, what the shop made of it is never touched again.
 */
final class TopBarSeeder extends Seeder
{
    /** @var array<string, string> */
    private const array LABELS = [
        'tr' => 'Hizmetlerimiz',
        'en' => 'Our Services',
        'de' => 'Unsere Leistungen',
        'fr' => 'Nos services',
        'nl' => 'Onze diensten',
    ];

    private const array NETWORKS = ['facebook', 'instagram', 'youtube', 'pinterest', 'linkedin'];

    public function run(): void
    {
        if (Menu::query()->where('location_key', MenuLocation::TopBar)->exists()) {
            return;
        }

        (new TopBarServicesSeeder)->run();

        foreach (DB::table('locales')->whereIn('code', array_keys(self::LABELS))->pluck('code') as $locale) {
            $menu = Menu::query()->firstOrCreate(['location_key' => MenuLocation::TopBar, 'locale' => (string) $locale]);

            if (! $menu->items()->exists()) {
                $menu->items()->create(['label' => self::LABELS[(string) $locale], 'link_kind' => MenuLinkKind::Url, 'url' => LinkTarget::PLACEHOLDER, 'sort_order' => 0]);
            }
        }

        $settings = app(IntegrationSettings::class);

        if ($settings->social_profiles === []) {
            $settings->social_profiles = array_fill_keys(self::NETWORKS, LinkTarget::PLACEHOLDER);
            $settings->save();
        }
    }
}
