<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Models\Page;
use App\Models\ServiceRegion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The service-region strip of the footer (13.12.2026): the secondary footer menu holds one group whose heading leads to the
 * service-regions hub, then the provinces and districts our own teams visit, then a last link to the hub. Region pages exist in
 * Turkish only, so the strip is written in Turkish; a language without them shows no strip. A filled menu is left alone.
 */
final class FooterRegionStripSeeder extends Seeder
{
    private const string LOCALE = 'tr';

    private const string HEADING = 'Hizmet Bölgeleri';

    private const string ALL_REGIONS = 'Tüm Hizmet Bölgeleri';

    /** @var list<string> the provinces, then the districts, in the order the strip lists them */
    private const array PLACES = ['İstanbul', 'Kocaeli', 'Sakarya', 'Düzce', 'Bolu', 'Yalova', 'Maltepe', 'Kartal', 'Pendik', 'Tuzla', 'Çayırova', 'Darıca', 'Gebze', 'Dilovası'];

    public function run(): void
    {
        $hub = DB::table('pages')->where('kind', Page::KIND_SERVICE_REGION_HUB)->value('id');

        if ($hub === null) {
            return;
        }

        $links = [];

        foreach (self::PLACES as $place) {
            $pageId = ServiceRegion::query()->where('place_name', $place)->whereIn('level', [ServiceRegion::LEVEL_PROVINCE, ServiceRegion::LEVEL_DISTRICT])->value('page_id');

            if ($pageId !== null) {
                $links[] = ['label' => $place, 'kind' => MenuLinkKind::Page, 'target' => (int) $pageId];
            }
        }

        if ($links === []) {
            return;
        }

        $links[] = ['label' => self::ALL_REGIONS, 'kind' => MenuLinkKind::Page, 'target' => (int) $hub];

        (new FooterGroupWriter)->write(self::LOCALE, self::HEADING, ['kind' => MenuLinkKind::Page, 'target' => (int) $hub], $links, 0, MenuLocation::FooterSecondary);
    }
}
