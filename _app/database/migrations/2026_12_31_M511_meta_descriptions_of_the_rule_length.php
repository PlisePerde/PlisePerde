<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Meta descriptions under 140 characters (owner's Ahrefs audit, 15.12.2026: "meta description too short"; SEO-10 asks 140–160): the
 * fabric samples and product finder pages, which only showed their one-line introduction, the four blog categories, White Pleated
 * Blind and the German and Dutch home page get a description of 140–155 characters in every language. A description is written only
 * while it is empty or still shorter than the rule, so a text an editor has written since is kept.
 */
return new class extends Migration
{
    private const int MIN_LENGTH = 140;

    /**
     * column => [Turkish address or fixed key => [locale => description]]
     *
     * @var array<string, array<string, array<string, string>>>
     */
    private const array DESCRIPTIONS = [
        'route_key' => [
            SeoTarget::STORE_PAGE_PREFIX.'samples' => [
                'tr' => 'Kumaş Numuneleri: plise perde kumaşının rengini, dokusunu ve ışık geçirgenliğini kendi pencerenizde görün. Siparişten önce gün ışığında karşılaştırın.',
                'en' => 'Fabric Samples: see the colour, texture and light filtering of pleated blind fabric at your own window, in daylight, before you place an order.',
                'de' => 'Stoffmuster: Farbe, Struktur und Lichtdurchlass des Plissee-Stoffs schon vor der Bestellung am eigenen Fenster und bei Tageslicht in Ruhe prüfen.',
                'fr' => "Échantillons de tissu\u{202F}: voyez la couleur, la texture et le filtrage de la lumière du tissu plissé à votre fenêtre, en plein jour, avant de commander.",
                'nl' => 'Stofstalen: bekijk kleur, structuur en lichtdoorlatendheid van plissé-stof bij uw eigen raam en bij daglicht, al ruim voordat u een bestelling plaatst.',
            ],
            SeoTarget::STORE_PAGE_PREFIX.'finder' => [
                'tr' => 'Hangi Plise Bana Uygun? Birkaç kısa soruyu yanıtlayın. Pencerenize ve ihtiyacınıza uyan, ölçüye özel üretilen plise perde modellerini tek listede görün.',
                'en' => 'Which Pleated Blind Suits Me? Answer a few short questions and see, in one list, the made-to-measure pleated blinds that suit your window and your needs.',
                'de' => 'Welches Plissee passt zu mir? Ein paar kurze Fragen beantworten und in einer Liste die Plissees nach Maß sehen, die zu Ihrem Fenster und Bedarf passen.',
                'fr' => "Quel store plissé me convient\u{202F}? Répondez à quelques questions courtes et voyez, en une liste, les stores plissés sur mesure adaptés à votre fenêtre.",
                'nl' => 'Welk plisségordijn past bij mij? Beantwoord een paar korte vragen en zie in één lijst de plisségordijnen op maat die bij uw raam en uw wensen passen.',
            ],
            SeoTarget::ROUTE_HOME => [
                'de' => 'Plise Perde fertigt Plissees nach Maß für Glasbalkone und Fenster. Farbe und Stoff wählen, Breite und Höhe eingeben und den Preis sofort online sehen.',
                'nl' => 'Plise Perde maakt plisségordijnen op maat voor glazen balkons en ramen. Kies kleur en stof, voer breedte en hoogte in en zie direct online de prijs.',
            ],
        ],
        'page_id' => [
            'genel' => [
                'tr' => 'Plise perde nedir, mekanizması nasıl çalışır ve nasıl üretilir? Plise perdeyi temelden tanıtan yazıların tamamını bu kategoride sırasıyla okuyun.',
                'en' => 'What is a pleated blind, how does its mechanism work and how is it made? Read the articles that introduce the pleated blind from the ground up.',
                'de' => 'Was ist ein Plissee, wie funktioniert seine Mechanik und wie wird es gefertigt? Hier finden Sie die Beiträge, die das Plissee von Grund auf erklären.',
                'fr' => "Qu’est-ce qu’un store plissé, comment fonctionne son mécanisme et comment est-il fabriqué\u{202F}? Lisez ici les articles qui le présentent pas à pas.",
                'nl' => 'Wat is een plisségordijn, hoe werkt het mechanisme en hoe wordt het gemaakt? Lees hier de artikelen die het plisségordijn vanaf de basis uitleggen.',
            ],
            'olcu-ve-montaj' => [
                'tr' => 'Plise perde ölçüsü nasıl alınır, perde nasıl takılır ve gerektiğinde nasıl sökülür? Ölçü alma, montaj ve söküm rehberlerini bu sayfada bulun.',
                'en' => 'How do you measure a window for a pleated blind, install the blind and take it down again? Find the measuring, installation and removal guides here.',
                'de' => 'Wie misst man das Fenster für ein Plissee aus, wie wird es montiert und wieder abgenommen? Hier finden Sie die Ratgeber zu Aufmaß, Montage und Ausbau.',
                'fr' => "Comment mesurer une fenêtre pour un store plissé, le poser puis le déposer\u{202F}? Retrouvez ici les guides de prise de mesures, de pose et de dépose.",
                'nl' => 'Hoe meet u een raam op voor een plisségordijn, hoe monteert u het en hoe haalt u het weer weg? Hier vindt u de gidsen voor opmeten, monteren en demonteren.',
            ],
            'bakim-ve-onarim' => [
                'tr' => 'Plise perde nasıl temizlenir, kopan ip nasıl değiştirilir ve arızalanan mekanizma nasıl onarılır? Bakım ve onarım rehberlerini bu sayfada bulun.',
                'en' => 'How do you clean a pleated blind, replace a broken cord and fix a faulty mechanism? Find the pleated blind care and repair guides together on this page.',
                'de' => 'Wie reinigt man ein Plissee, ersetzt eine gerissene Schnur und repariert eine defekte Mechanik? Hier finden Sie die Ratgeber zu Pflege und Reparatur.',
                'fr' => "Comment nettoyer un store plissé, remplacer un cordon cassé et réparer un mécanisme défaillant\u{202F}? Retrouvez ici les guides d’entretien et de réparation.",
                'nl' => 'Hoe reinigt u een plisségordijn, vervangt u een gebroken koord en herstelt u een defect mechanisme? Hier vindt u de gidsen voor onderhoud en reparatie.',
            ],
            'kumas-ve-malzeme' => [
                'tr' => 'Plise perde kumaşı nasıl seçilir, ışık geçirgenliği nasıl okunur ve perde hangi malzemelerden oluşur? Kumaş ve malzeme rehberlerini bu sayfada bulun.',
                'en' => 'How do you choose pleated blind fabric, read its light transmission and know what the blind is made of? Find the fabric and material guides on this page.',
                'de' => 'Wie wählt man Plissee-Stoff, wie liest man seinen Lichtdurchlass und woraus besteht ein Plissee? Hier finden Sie die Ratgeber zu Stoff und Material.',
                'fr' => "Comment choisir le tissu d’un store plissé, lire sa transmission lumineuse et savoir de quoi il est fait\u{202F}? Retrouvez ici les guides tissu et matériaux.",
                'nl' => 'Hoe kiest u plissé-stof, hoe leest u de lichtdoorlatendheid en waaruit bestaat een plisségordijn? Hier vindt u de gidsen over stof en materialen.',
            ],
        ],
        'product_id' => [
            'beyaz-plise-perde' => [
                'tr' => 'Beyaz Plise Perde: doğramayla aynı temiz tonda, odaya ferahlık ve aydınlık katan renktir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.',
                'en' => 'White Pleated Blind: the same clean tone as the window frame, for a fresh and airy room. Made to your size; enter width and height, see the price at once.',
                'de' => 'Weiß Plissee: im reinen Weiß des Fensterrahmens, hell und leicht für schlichte Räume. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.',
                'fr' => "Store plissé blanc\u{202F}: la même teinte nette que le cadre, pour une pièce claire et aérée. Fabriqué à vos dimensions\u{202F}; saisissez vos mesures, voyez le prix.",
                'nl' => 'Wit plisségordijn: dezelfde frisse tint als het kozijn, voor een lichte, luchtige ruimte. Op maat gemaakt; voer uw maten in en zie direct de prijs.',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $column => $targets) {
            foreach ($targets as $key => $texts) {
                $value = $column === 'route_key' ? $key : DB::table('slugs')->where('locale', 'tr')->where('slug', $key)->value($column);

                if ($value === null) {
                    continue;
                }

                foreach ($texts as $locale => $description) {
                    $this->write($column, $value, $locale, $description);
                }
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // The previous descriptions were shorter than the rule; nothing is restored.
    }

    private function write(string $column, int|string $value, string $locale, string $description): void
    {
        if (! DB::table('locales')->where('code', $locale)->exists()) {
            return;
        }

        $row = DB::table('seo_metadata')->where($column, $value)->where('locale', $locale);
        $current = trim((string) (clone $row)->value('meta_description'));

        if (mb_strlen($current) >= self::MIN_LENGTH) {
            return;
        }

        if ((clone $row)->exists()) {
            $row->update(['meta_description' => $description, 'updated_at' => now()]);

            return;
        }

        DB::table('seo_metadata')->insert([$column => $value, 'locale' => $locale, 'meta_description' => $description, 'created_at' => now(), 'updated_at' => now()]);
    }
};
