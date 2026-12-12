<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Product category pages (seven categories, every language): the text under the heading is rewritten without colour lists or size
 * limits that would go stale (the page lists those from the data), and the search title (30 to 55 characters) and description (140
 * to 155) open with the category name. A search row that already fits is left alone. The French honeycomb name gets the typographic
 * apostrophe the other texts use.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    /** @var list<array{string, string, string, string, string}> */
    private const array TEXTS = [
        ['duz-plise-perde', 'tr', 'Düz Plise Perde: Sade Kumaş, Ölçüye Özel Üretim', 'sade kumaşlı plise perdeler; pencerenizin ölçüsüne göre üretilir, renk seçenekleri arasından seçip fiyatı ölçü girince hemen görürsünüz.', 'Sade kumaşlı, pencerenizin ölçüsüne göre üretilen plise perdeler. Renk seçeneklerini inceleyin, en ve boyu girin, fiyatı hemen görün.'],
        ['duz-plise-perde', 'en', 'Plain Pleated Blinds: Made to Measure', 'pleated blinds in plain fabric, made to your window size; choose a colour, enter your size and see the price instantly.', 'Pleated blinds in plain fabric, made to the size of your window. Browse the colour options, enter your width and height and see the price right away.'],
        ['duz-plise-perde', 'de', 'Einfarbige Plissees: Stoff nach Maß', 'Plissees aus einfarbigem Stoff, nach Ihrem Fenstermaß gefertigt; Farbe wählen, Maß eingeben und den Preis sofort sehen.', 'Plissees aus einfarbigem Stoff, nach Maß für Ihr Fenster gefertigt. Farben ansehen, Breite und Höhe eingeben und den Preis sofort sehen.'],
        ['duz-plise-perde', 'fr', 'Stores plissés unis : tissu uni sur mesure', 'stores plissés en tissu uni, fabriqués à vos dimensions ; choisissez un coloris, saisissez vos mesures, voyez le prix aussitôt.', 'Des stores plissés en tissu uni, fabriqués aux dimensions de votre fenêtre. Parcourez les coloris, saisissez largeur et hauteur et voyez le prix aussitôt.'],
        ['duz-plise-perde', 'nl', 'Effen plisségordijnen: stof op maat', 'plisségordijnen van effen stof, op maat van uw raam gemaakt; kies een kleur, voer de maten in en zie direct de prijs.', 'Plisségordijnen van effen stof, op maat van uw raam gemaakt. Bekijk de kleuren, voer breedte en hoogte in en zie meteen de prijs.'],
        ['blackout-plise-perde', 'tr', 'Blackout Plise Perde: Işığı Kesen Karartma Kumaş', 'karartma kumaşlı plise perdeler yatak ve çocuk odaları için ölçünüze göre üretilir; ışığı büyük ölçüde keser, ölçüyü siz girersiniz.', 'Karartma kumaşlı plise perdeler; yatak odaları ve çocuk odaları için ölçünüze göre üretilir. Kumaş ışığın büyük bölümünü keser, uykunuzu gün ışığından korur.'],
        ['blackout-plise-perde', 'en', 'Blackout Pleated Blinds: Block Out the Light', 'pleated blinds in blackout fabric, made to measure for bedrooms and kids’ rooms; they block most light, you enter the size.', 'Pleated blinds in blackout fabric, made to measure for bedrooms and children’s rooms. The fabric blocks most of the light so daylight does not interrupt sleep.'],
        ['blackout-plise-perde', 'de', 'Verdunkelnde Plissees: Licht abhalten', 'Plissees aus Verdunkelungsstoff, nach Maß für Schlaf- und Kinderzimmer; sie halten das meiste Licht ab, Maß selbst eingeben.', 'Plissees aus Verdunkelungsstoff, nach Maß für Schlaf- und Kinderzimmer gefertigt. Der Stoff hält den größten Teil des Lichts ab, Tageslicht stört den Schlaf nicht.'],
        ['blackout-plise-perde', 'fr', 'Stores plissés occultants : lumière coupée', 'stores plissés en tissu occultant sur mesure pour chambres et chambres d’enfant ; ils coupent l’essentiel de la lumière.', 'Des stores plissés en tissu occultant, fabriqués à vos dimensions pour les chambres et chambres d’enfant. Le tissu coupe l’essentiel de la lumière du jour.'],
        ['blackout-plise-perde', 'nl', 'Verduisterende plisségordijnen: weinig licht', 'plisségordijnen van verduisterende stof, op maat voor slaap- en kinderkamers; ze houden veel licht tegen, u voert maten in.', 'Plisségordijnen van verduisterende stof, op maat gemaakt voor slaapkamers en kinderkamers. De stof houdt het grootste deel van het daglicht tegen.'],
        ['gece-gunduz-plise-perde', 'tr', 'Gece Gündüz Plise Perde: Işığı Siz Ayarlayın', 'ışık geçiren ve karartan kumaş bir arada; gün boyu ışığı ayarlayın, gece mahremiyetinizi koruyun, ölçüyü siz girin.', 'Işık geçiren ve karartan kumaş bir arada; odanıza giren ışığı gün boyu siz ayarlarsınız. İki katmanlı yapı gündüz ışığı süzer, gece mahremiyet sağlar.'],
        ['gece-gunduz-plise-perde', 'en', 'Day and Night Pleated Blinds: Control Light', 'pleated blinds combining light-filtering and darkening fabric; adjust light all day, keep privacy at night, enter your size.', 'Light-filtering and darkening fabric in one blind, so you set the light in the room all day. The two-layer fabric softens daylight and gives privacy at night.'],
        ['gece-gunduz-plise-perde', 'de', 'Tag-und-Nacht-Plissees: Licht steuern', 'Plissees mit lichtdurchlässigem und abdunkelndem Stoff; Licht tagsüber steuern, nachts Privatsphäre wahren, Maß selbst eingeben.', 'Lichtdurchlässiger und abdunkelnder Stoff in einem Plissee: So steuern Sie das Licht im Lauf des Tages selbst. Der zweilagige Stoff schützt nachts die Privatsphäre.'],
        ['gece-gunduz-plise-perde', 'fr', 'Stores plissés jour et nuit : lumière réglable', 'stores plissés alliant tissu tamisant et occultant ; réglez la lumière le jour, intimité la nuit, saisissez vos mesures.', 'Un tissu tamisant et un tissu occultant réunis : vous réglez la lumière dans la pièce toute la journée. Les deux couches préservent aussi votre intimité la nuit.'],
        ['gece-gunduz-plise-perde', 'nl', 'Dag-en-nacht plisségordijnen: stuur het licht', "plisségordijnen met lichtdoorlatende en verduisterende stof; regel overdag het licht, 's nachts privacy, voer maten in.", "Lichtdoorlatende en verduisterende stof in één gordijn: u regelt het licht in uw kamer de hele dag zelf. De twee stoflagen geven 's nachts privacy."],
        ['cam-balkon-plise-perde', 'tr', 'Cam Balkon Plise Perde: Ölçüye Özel Model', 'cam balkon plise perdeleri kanat ölçünüze göre üretilir; cama yakın durur, güneşi içeriden keser, mahremiyet ve oturma konforu sağlar.', 'Cam balkon kanatlarınızın ölçüsüne göre üretilen, cama yakın duran plise perdeler. Katlanır cam balkonda perde kanatla birlikte hareket eder, güneşi içeriden keser.'],
        ['cam-balkon-plise-perde', 'en', 'Glass Balcony Pleated Blinds: Made to Measure', 'pleated blinds made to the size of your balcony glazing panels, close to the glass; they block sun and add privacy.', 'Pleated blinds made to the size of your balcony glazing panels, sitting close to the glass. On a folding glass balcony the blind moves with the panel and blocks the sun.'],
        ['cam-balkon-plise-perde', 'de', 'Plissees für Glasbalkone: Maßanfertigung', 'Plissees nach Maß Ihrer Glasbalkon-Flügel, nah an der Scheibe; sie halten die Sonne von innen ab und sorgen für Privatsphäre.', 'Plissees nach Maß für die Flügel Ihres Glasbalkons, die nah an der Scheibe sitzen. Beim faltbaren Glasbalkon bewegt sich das Plissee mit dem Flügel mit.'],
        ['cam-balkon-plise-perde', 'fr', 'Stores plissés pour balcon vitré : sur mesure', 'stores plissés aux dimensions de vos vantaux, au plus près de la vitre ; ils arrêtent le soleil, donnent de l’intimité.', 'Des stores plissés fabriqués aux dimensions des vantaux de votre balcon vitré, au plus près de la vitre. Sur un balcon repliable, le store suit le vantail.'],
        ['cam-balkon-plise-perde', 'nl', 'Plisségordijnen voor glazen balkons: op maat', 'plisségordijnen op maat van uw glaspanelen, dicht tegen het glas; ze houden de zon tegen en geven privacy.', 'Plisségordijnen op maat van de glaspanelen van uw balkon, dicht tegen het glas. Bij een vouwbaar glazen balkon beweegt het gordijn met het paneel mee.'],
        ['honeycomb-plise-perde', 'tr', 'Petekli Plise Perde: Honeycomb Ölçüye Özel', 'petekli (honeycomb) plise perdeler hücreli kumaşla ölçünüze göre üretilir; hava katmanı ısı ve ses yalıtımına yardımcı olabilir.', 'Hücreli petek kumaşıyla pencerenizin ölçüsüne göre üretilen honeycomb plise perdeler. Kumaşın hücrelerinde kalan hava katmanı ısı ve ses yalıtımına yardımcı olabilir.'],
        ['honeycomb-plise-perde', 'en', 'Honeycomb Pleated Blinds: Made to Measure', 'pleated blinds with cellular fabric, made to your window size; the air in the cells may help with heat and sound insulation.', 'Pleated blinds with a honeycomb fabric, made to the size of your window. The layer of air trapped in the cells of the fabric may help with heat and sound insulation.'],
        ['honeycomb-plise-perde', 'de', 'Wabenplissees: Wabenstoff nach Maß', 'Plissees mit Wabenstoff, nach Ihrem Fenstermaß gefertigt; die Luftschicht in den Kammern kann Wärme- und Schalldämmung unterstützen.', 'Plissees mit Wabenstoff, nach Maß für Ihr Fenster gefertigt. Die Luftschicht in den Kammern des Stoffs kann die Wärme- und Schalldämmung unterstützen.'],
        ['honeycomb-plise-perde', 'fr', 'Stores plissés nid d’abeille : sur mesure', 'stores plissés à tissu alvéolaire sur mesure ; la couche d’air des alvéoles peut aider l’isolation thermique et phonique.', 'Des stores plissés à tissu nid d’abeille, fabriqués aux dimensions de votre fenêtre. La couche d’air des alvéoles peut contribuer à l’isolation thermique et phonique.'],
        ['honeycomb-plise-perde', 'nl', 'Honingraat plisségordijnen: op maat', 'plisségordijnen met cellenstof, op maat van uw raam; de luchtlaag in de cellen kan helpen bij warmte- en geluidsisolatie.', 'Plisségordijnen met honingraatstof, op maat van uw raam gemaakt. De luchtlaag in de cellen van de stof kan helpen bij warmte- en geluidsisolatie.'],
        ['duet-plise-perde', 'tr', 'Düet Plise Perde: İki Katmanlı Kumaş Sistemi', 'düet plise perdelerde iki kumaş katmanı tek sistemde birleşir ve bağımsız açılır; gündüz ışığı yumuşatır, gece kapalı katman sunar.', 'Düzenli kat görünümlü, iki kumaş katmanlı plise perdeler; ölçünüze göre üretilir. Katmanlar birbirinden bağımsız açılıp kapanır, ışığı gün içinde ayarlarsınız.'],
        ['duet-plise-perde', 'en', 'Duette Pleated Blinds: Two-Layer Fabric', 'pleated blinds that join two fabric layers in one system, opening independently: softer light by day, a more closed layer at night.', 'Pleated blinds in duette fabric with even pleats, made to measure. Two fabric layers sit in one system and open and close independently of each other.'],
        ['duet-plise-perde', 'de', 'Duo-Plissees: zweilagiger Stoff nach Maß', 'Plissees mit zwei Stofflagen in einem System, die sich unabhängig öffnen: tagsüber mildes Licht, nachts eine geschlossenere Lage.', 'Plissees aus Duo-Stoff mit gleichmäßigem Faltenbild, nach Maß gefertigt. Zwei Stofflagen sind in einem System vereint und lassen sich unabhängig öffnen und schließen.'],
        ['duet-plise-perde', 'fr', 'Stores plissés duo : deux couches de tissu', 'stores plissés à deux couches de tissu dans un système, qui s’ouvrent indépendamment : lumière douce le jour, plus opaque la nuit.', 'Des stores plissés duo aux plis réguliers, fabriqués à vos dimensions. Deux couches de tissu se réunissent dans un seul système et s’ouvrent indépendamment l’une de l’autre.'],
        ['duet-plise-perde', 'nl', 'Duo plisségordijnen: twee stoflagen op maat', "plisségordijnen met twee stoflagen in één systeem die los openen: overdag zacht licht, 's nachts een meer gesloten laag, op maat.", 'Duo plisségordijnen met gelijkmatige plooien, op maat van uw raam gemaakt. Twee stoflagen zitten in één systeem en openen en sluiten onafhankelijk van elkaar.'],
        ['plise-perde-yedek-parca', 'tr', 'Plise Perde Yedek Parça: Onarım ve Yenileme', 'plise perdenizi onarmak ve yenilemek için yedek parçalar; ip değiştirme ve tamir adımları rehberlerimizde, emin değilseniz yazın.', 'Plise perdenizi onarmak ve yenilemek için yedek parçalar. İp değiştirme ve tamir adımlarını rehber yazılarımızda bulabilirsiniz; parçayı seçemezseniz bize ulaşın.'],
        ['plise-perde-yedek-parca', 'en', 'Pleated Blind Spare Parts: Repair and Refresh', 'spare parts to repair and refresh your pleated blind; cord replacement steps are in our guides, or contact us if unsure.', 'Spare parts to repair and refresh your pleated blind. You can find the cord replacement and repair steps in our guide articles, or contact us if you are unsure.'],
        ['plise-perde-yedek-parca', 'de', 'Plissee-Ersatzteile: reparieren und auffrischen', 'Ersatzteile, um Ihr Plissee zu reparieren und aufzufrischen; Schnurwechsel-Schritte stehen in unseren Ratgebern, wir helfen gern.', 'Ersatzteile, um Ihr Plissee zu reparieren und aufzufrischen. Schritte zum Schnurwechsel und zur Reparatur finden Sie in unseren Ratgeberbeiträgen.'],
        ['plise-perde-yedek-parca', 'fr', 'Pièces détachées pour stores plissés : réparer', 'pièces détachées pour réparer et rafraîchir votre store plissé ; cordon expliqué dans nos guides, ou contactez-nous.', 'Des pièces détachées pour réparer et rafraîchir votre store plissé. Les étapes de remplacement du cordon figurent dans nos articles ; contactez-nous au besoin.'],
        ['plise-perde-yedek-parca', 'nl', 'Onderdelen voor plisségordijnen: repareren', 'onderdelen om uw plisségordijn te repareren en op te knappen; het koord vervangen leest u in onze gidsen, of bel ons.', 'Onderdelen om uw plisségordijn te repareren en op te knappen. Hoe u het koord vervangt, leest u in onze artikelen; twijfelt u, neem dan contact met ons op.'],
    ];

    public function up(): void
    {
        $locales = DB::table('locales')->pluck('code')->all();

        DB::table('category_translations')->where('locale', 'fr')->where('name', "Stores plissés nid d'abeille")->update(['name' => 'Stores plissés nid d’abeille']);

        foreach (self::TEXTS as [$slug, $locale, $title, $body, $description]) {
            $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', $slug)->value('category_id');
            $name = $categoryId === null ? null : DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale)->value('name');

            if ($name === null || ! in_array($locale, $locales, true)) {
                continue;
            }

            DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale)->update(['description' => $description]);

            $metaDescription = $name.($locale === 'fr' ? "\u{202F}: " : ': ').$body;
            $query = DB::table('seo_metadata')->where('category_id', $categoryId)->where('locale', $locale);
            $current = $query->first(['meta_title', 'meta_description']);

            if ($current === null) {
                DB::table('seo_metadata')->insert(['category_id' => $categoryId, 'locale' => $locale, 'meta_title' => $title, 'meta_description' => $metaDescription, 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }

            $changes = [];

            if (! $this->fits((string) $current->meta_title, $name, 30, 55)) {
                $changes['meta_title'] = $title;
            }

            if (! $this->fits((string) $current->meta_description, $name, 140, 155)) {
                $changes['meta_description'] = $metaDescription;
            }

            if ($changes !== []) {
                $query->update($changes + ['updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // The previous texts broke the rules; nothing is restored.
    }

    private function fits(string $text, string $name, int $min, int $max): bool
    {
        $length = mb_strlen($text);

        return $length >= $min && $length <= $max && str_starts_with($text, $name) && ($text === $name || in_array(mb_substr($text, mb_strlen($name), 1), self::SEPARATORS, true));
    }
};
