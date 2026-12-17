<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Routing\ContentUrl;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page SEO audit (owner's decision 16.12.2026, "fix everything", spec 094 design.md sixth round). In every language:
 * the fabric finder points the sheer needs at the sheer category and the "private after dark" alternative at blackout; the slider
 * loses its cut-off, embellished sentence, names its picture and sends its second button to the measuring guide instead of the
 * cart (a noindex page); the running strip drops the unverified "to the millimetre" and "measuring appointment" claims; the gallery
 * page's summary names what its photos show; the Turkish gallery groups carry the category names; the top bar's "Corporate" and
 * "Our services" links lead to their pages instead of "#". Each value is written only while it still holds what it had before, so
 * an editor's own change is never overwritten.
 */
return new class extends Migration
{
    /** The Turkish addresses the rows are found by: ids differ between databases, addresses do not. */
    private const string PLAIN = 'duz-plise-perde';

    private const string BLACKOUT = 'blackout-plise-perde';

    private const string SHEER = 'tul-plise-perde';

    private const string GALLERY_PAGE = 'galeri';

    private const string CORPORATE_PAGE = 'kurumsal';

    private const string SERVICES_PAGE = 'hizmetlerimiz';

    private const string MEASURING_GUIDE_PAGE = 'olcu-rehberi';

    /** @var array<string, string|null> category address => public id */
    private array $categories = [];

    /** locale => the reason of the blackout alternative for "private after dark" (fabric finder, need 4). */
    private const array PRIVATE_REASON = [
        'tr' => 'Işık geçirmez kumaş, lamba yanarken içerideki görüntüyü dışarıya vermez.',
        'en' => 'Light-blocking fabric keeps the room hidden from outside, even with the lamps on.',
        'de' => 'Lichtundurchlässiger Stoff lässt auch bei brennender Lampe keinen Blick ins Innere zu.',
        'fr' => 'Le tissu occultant ne laisse rien voir de l’intérieur, même lampes allumées.',
        'nl' => 'Lichtdichte stof laat ook met brandende lampen niets van binnen zien.',
    ];

    /** locale => the slide's sentence, its picture's description and its second button. */
    private const array SLIDE = [
        'tr' => ['text' => 'En ve boyu yazdığınız anda fiyat ekrana gelir. Kumaşı önce ücretsiz numuneyle evinizde inceleyin; perde, girdiğiniz ölçüye göre üretilir.', 'alt' => 'Koyu yeşil plise perdenin üst profilini tutup bahçeye bakan kadın', 'label' => 'Ölçü Rehberi'],
        'en' => ['text' => 'The price appears as soon as you enter the width and drop. A free sample shows the fabric at home; the blind is made to your size.', 'alt' => 'Woman holding the top rail of a dark green pleated blind and looking out at the garden', 'label' => 'Measuring Guide'],
        'de' => ['text' => 'Der Preis erscheint, sobald Sie Breite und Höhe eingeben. Ein kostenloses Muster zeigt den Stoff bei Ihnen zu Hause; das Plissee entsteht nach Ihrem Maß.', 'alt' => 'Frau hält die obere Schiene eines dunkelgrünen Plissees und blickt in den Garten', 'label' => 'Messanleitung'],
        'fr' => ['text' => 'Le prix s’affiche dès que vous saisissez la largeur et la hauteur. Un échantillon gratuit montre le tissu chez vous ; le store est fabriqué à vos mesures.', 'alt' => 'Femme tenant le profilé supérieur d’un store plissé vert foncé, le regard tourné vers le jardin', 'label' => 'Guide de mesure'],
        'nl' => ['text' => 'De prijs verschijnt zodra u breedte en hoogte invoert. Een gratis staal toont de stof bij u thuis; het plissé wordt op uw maat gemaakt.', 'alt' => 'Vrouw houdt de bovenste lijst van een donkergroen plissé vast en kijkt naar de tuin', 'label' => 'Meetgids'],
    ];

    /** locale => [old strip sentence => new one]. */
    private const array TICKER = [
        'tr' => ['Milimetre hassasiyetinde üretim.' => 'En ve boyunuza göre kesilir.', 'Ölçü rehberi ve ölçüm randevusu.' => 'Ölçü rehberi ve telefonla yardım.'],
        'en' => ['Produced to the millimetre.' => 'Cut to your width and drop.', 'Measuring guide and measuring appointments.' => 'Measuring guide and help by phone.'],
        'de' => ['Millimetergenau gefertigt.' => 'Nach Ihrer Breite und Höhe zugeschnitten.', 'Messanleitung und Aufmaßtermin.' => 'Messanleitung und Hilfe am Telefon.'],
        'fr' => ['Une précision au millimètre.' => 'Coupé à votre largeur et à votre hauteur.', 'Guide de mesure et rendez-vous.' => 'Guide de mesure et aide par téléphone.'],
        'nl' => ['Tot op de millimeter geproduceerd.' => 'Op uw breedte en hoogte gesneden.', 'Meetgids en meetafspraak.' => 'Meetgids en hulp per telefoon.'],
    ];

    /** locale => [old gallery page summary fragment that names rooms the photos do not show, new summary]. */
    private const array GALLERY_SUMMARY = [
        'tr' => ['çocuk odası', 'Plise, petekli ve düet perde örnekleri: kumaş dokusunu, pile aralığını ve profil ayrıntısını yakından inceleyin.'],
        'en' => ['children’s rooms', 'Examples of pleated, honeycomb and duette blinds: a close look at fabric texture, pleat spacing and profile details.'],
        'de' => ['Kinderzimmern', 'Beispiele für Plissees, Waben- und Duo-Plissees: Stoffstruktur, Faltenabstand und Profildetails aus der Nähe.'],
        'fr' => ['chambre d’enfant', 'Exemples de stores plissés, nid d’abeille et duo : texture du tissu, écart des plis et détails du profilé, vus de près.'],
        'nl' => ['kinderkamers', 'Voorbeelden van plissé-, honingraat- en duogordijnen: stofstructuur, plooiafstand en profieldetails van dichtbij.'],
    ];

    /** Turkish gallery group names => the category names the rest of the site uses. */
    private const array GROUP_NAMES = ['Honeycomb Plise Perde' => 'Petekli Plise Perde', 'Düet Perde' => 'Düet Plise Perde'];

    public function up(): void
    {
        $homeId = Page::query()->where('kind', Page::KIND_HOME)->value('id');

        if ($homeId !== null) {
            foreach (DB::table('page_translations')->where('page_id', $homeId)->get(['id', 'locale', 'content_blocks']) as $row) {
                $this->fixHome((int) $row->id, (string) $row->locale, (string) $row->content_blocks);
            }
        }

        $galleryId = $this->pageId(self::GALLERY_PAGE);

        foreach ($galleryId === null ? [] : self::GALLERY_SUMMARY as $locale => [$wrong, $summary]) {
            DB::table('page_translations')->where('page_id', $galleryId)->where('locale', $locale)->where('summary', 'like', '%'.$wrong.'%')
                ->update(['summary' => $summary, 'updated_at' => now()]);
        }

        foreach (self::GROUP_NAMES as $before => $after) {
            DB::table('gallery_group_translations')->where('locale', 'tr')->where('name', $before)->update(['name' => $after, 'updated_at' => now()]);
        }

        $this->linkTopBar();

        app(CacheVersions::class)->bumpContentAfterCommit();
        app(CacheVersions::class)->bumpAfterCommit(CacheVersions::MENU);
    }

    private function fixHome(int $id, string $locale, string $stored): void
    {
        $document = json_decode($stored, true);

        if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
            return;
        }

        $blocks = array_values($document['blocks']);

        foreach ($blocks as $index => $block) {
            $blocks[$index] = match ($block['type'] ?? null) {
                'fabric_finder' => $this->fixFinder($block, $locale),
                'slider' => $this->fixSlider($block, $locale),
                'ticker' => $this->fixTicker($block, $locale),
                default => $block,
            };
        }

        if ($blocks !== array_values($document['blocks'])) {
            DB::table('page_translations')->where('id', $id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }
    }

    /**
     * Needs 3 ("see outside") and 5 ("soften the light") describe sheer fabric under the plain category; need 4's alternative
     * describes a semi-blackout fabric the plain category does not name.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function fixFinder(array $block, string $locale): array
    {
        $needs = array_values((array) ($block['needs'] ?? []));
        $plain = $this->category(self::PLAIN);

        foreach ([2 => self::SHEER, 4 => self::SHEER, 3 => self::BLACKOUT] as $need => $address) {
            $category = $this->category($address);

            foreach ((array) ($needs[$need]['picks'] ?? []) as $pick => $row) {
                if ($plain === null || $category === null || ($row['category_id'] ?? null) !== $plain) {
                    continue;
                }

                $needs[$need]['picks'][$pick]['category_id'] = $category;

                if ($address === self::BLACKOUT && isset(self::PRIVATE_REASON[$locale])) {
                    $needs[$need]['picks'][$pick]['reason'] = self::PRIVATE_REASON[$locale];
                }
            }
        }

        return ['needs' => $needs] + $block;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function fixSlider(array $block, string $locale): array
    {
        $slide = $block['slides'][0] ?? null;

        if (! is_array($slide) || ! isset(self::SLIDE[$locale]) || ! str_ends_with((string) ($slide['text'] ?? ''), '..')) {
            return $block;
        }

        $guideId = $this->pageId(self::MEASURING_GUIDE_PAGE);
        $guide = $guideId === null ? null : DB::table('slugs')->where('page_id', $guideId)->where('locale', $locale)->value('slug');
        $slide['text'] = self::SLIDE[$locale]['text'];
        $slide['image_alt'] = self::SLIDE[$locale]['alt'];

        if (is_string($guide)) {
            $slide['secondary_label'] = self::SLIDE[$locale]['label'];
            $slide['secondary_url'] = app(ContentUrl::class)->path($guide, $locale);
        }

        $block['slides'][0] = $slide;

        if (is_int($slide['media_id'] ?? null)) {
            $this->describePicture($slide['media_id'], $locale, self::SLIDE[$locale]['alt']);
        }

        return $block;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function fixTicker(array $block, string $locale): array
    {
        foreach ((array) ($block['items'] ?? []) as $index => $item) {
            $text = (string) ($item['text'] ?? '');

            if (isset(self::TICKER[$locale][$text])) {
                $block['items'][$index]['text'] = self::TICKER[$locale][$text];
            }
        }

        return $block;
    }

    /** The top bar's "Corporate" and "Our services" (first and second item, still "#") become links to their pages. */
    private function linkTopBar(): void
    {
        $menus = DB::table('menus')->where('location_key', 'top_bar')->pluck('id');

        foreach ($menus as $menuId) {
            $items = DB::table('menu_items')->where('menu_id', $menuId)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get(['id', 'url']);

            foreach ([0 => self::CORPORATE_PAGE, 1 => self::SERVICES_PAGE] as $position => $address) {
                $item = $items->get($position);
                $pageId = $this->pageId($address);

                if ($item !== null && $pageId !== null && $item->url === '#') {
                    DB::table('menu_items')->where('id', $item->id)->update(['link_kind' => 'page', 'page_id' => $pageId, 'url' => null, 'updated_at' => now()]);
                }
            }
        }
    }

    /** The slide's picture gets a description in the language; it is also the home page's share picture (`og:image:alt`). */
    private function describePicture(int $mediaId, string $locale, string $alt): void
    {
        $row = DB::table('media')->where('id', $mediaId)->first(['custom_properties']);
        $properties = $row === null ? null : json_decode((string) $row->custom_properties, true);

        if (! is_array($properties) || filled($properties['alt'][$locale] ?? null)) {
            return;
        }

        $properties['alt'] = [$locale => $alt] + (is_array($properties['alt'] ?? null) ? $properties['alt'] : []);
        DB::table('media')->where('id', $mediaId)->update(['custom_properties' => json_encode($properties, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    private function pageId(string $turkishAddress): ?int
    {
        $id = DB::table('slugs')->where('locale', 'tr')->where('slug', $turkishAddress)->value('page_id');

        return is_numeric($id) ? (int) $id : null;
    }

    private function category(string $turkishAddress): ?string
    {
        if (! array_key_exists($turkishAddress, $this->categories)) {
            $id = DB::table('slugs')->where('locale', 'tr')->where('slug', $turkishAddress)->value('category_id');
            $publicId = $id === null ? null : DB::table('categories')->where('id', $id)->value('public_id');
            $this->categories[$turkishAddress] = is_string($publicId) ? $publicId : null;
        }

        return $this->categories[$turkishAddress];
    }

    /** Forward only: every value stays editable in the panel. */
    public function down(): void {}
};
