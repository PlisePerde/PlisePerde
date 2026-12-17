<?php

declare(strict_types=1);

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Slug;
use App\Services\Cache\CacheVersions;
use App\Services\Content\LinkTarget;
use Database\Seeders\Reference\TopBarServicesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Spec 099, ADR-0825 (17.12.2026): "Hizmetlerimiz" moves from the footer to the top bar, where it opens a list of the five service
 * pages, and "Kurumsal" leaves the top bar (the footer group and the drawer keep it). Only items still as they were written are
 * touched: a childless top bar item leading to the services or the company page (or still the placeholder with the first label),
 * and the footer group whose heading leads to the services page. The footer group's place stays free, so the groups after it keep
 * their columns. Nothing to undo: the menus are edited in the panel.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> the labels the first top bar wrote, per language: company, services */
    private const array FIRST_LABELS = [
        'tr' => ['Kurumsal', 'Hizmetlerimiz'],
        'en' => ['Company', 'Our Services'],
        'de' => ['Unternehmen', 'Unsere Leistungen'],
        'fr' => ['Entreprise', 'Nos services'],
        'nl' => ['Bedrijf', 'Onze diensten'],
    ];

    public function up(): void
    {
        $services = $this->pageId('hizmetlerimiz');
        $company = $this->pageId('kurumsal');

        if ($services === null) {
            return;
        }

        DB::transaction(function () use ($services, $company): void {
            foreach (Menu::query()->where('location_key', MenuLocation::TopBar)->get() as $menu) {
                $labels = self::FIRST_LABELS[$menu->locale] ?? [];

                foreach (MenuItem::query()->where('menu_id', $menu->id)->whereNull('parent_id')->get() as $item) {
                    if (MenuItem::query()->where('parent_id', $item->id)->exists()) {
                        continue;
                    }

                    if ($this->leadsTo($item, $company, $labels[0] ?? null) || $this->leadsTo($item, $services, $labels[1] ?? null)) {
                        $item->delete();
                    }
                }
            }

            (new TopBarServicesSeeder)->run();

            foreach (Menu::query()->where('location_key', MenuLocation::FooterPrimary)->get() as $menu) {
                $groups = MenuItem::query()->where('menu_id', $menu->id)->whereNull('parent_id')->where('link_kind', MenuLinkKind::Page)->where('page_id', $services)->pluck('id');

                MenuItem::query()->whereIn('parent_id', $groups)->delete();
                MenuItem::query()->whereIn('id', $groups)->delete();
            }
        });

        app(CacheVersions::class)->bump(CacheVersions::MENU);
        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the menus are edited again in the panel. */
    public function down(): void {}

    /** An item leads to a page when it links to it, or when it is still the placeholder under the label the first top bar gave it. */
    private function leadsTo(MenuItem $item, ?int $page, ?string $firstLabel): bool
    {
        if ($page !== null && $item->link_kind === MenuLinkKind::Page && (int) $item->page_id === $page) {
            return true;
        }

        return $firstLabel !== null && $item->label === $firstLabel && $item->link_kind === MenuLinkKind::Url && $item->url === LinkTarget::PLACEHOLDER;
    }

    private function pageId(string $slug): ?int
    {
        $id = Slug::query()->where('locale', 'tr')->where('slug', $slug)->value('page_id');

        return $id === null ? null : (int) $id;
    }
};
