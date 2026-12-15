<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Twenty indexable pages printed the same text in `<title>` and `<h1>` (owner's Ahrefs audit, 15.12.2026; SEO-05a): products and a
 * category named with the brand had no meta title (the template adds no brand to a name that holds it), others carried their heading
 * as the meta title. Each gets a title of its own in the pattern of its siblings: it opens with the page name, carries no brand (TD-130)
 * and stays under the result's pixel width (SEO-05b). A title is written only while the row still holds the value the audit found, so
 * text an editor has changed since is never overwritten.
 */
return new class extends Migration
{
    /**
     * column => [Turkish address or fixed key => [locale => [found title or null, new title]]]
     *
     * @var array<string, array<string, array<string, array{0: string|null, 1: string}>>>
     */
    private const array TITLES = [
        'product_id' => [
            'beyaz-plise-perde' => [
                'tr' => [null, 'Beyaz Plise Perde: Ölçüye Özel, Anında Fiyat'],
                'en' => [null, 'White Pleated Blind: Made to Measure, Instant Price'],
                'de' => [null, 'Weiß Plissee: Maßanfertigung, Sofortpreis'],
                'fr' => [null, "Store plissé blanc\u{202F}: sur mesure, prix immédiat"],
                'nl' => [null, 'Wit plisségordijn: op maat, direct de prijs'],
            ],
            'beyaz-tul-plise-perde' => [
                'tr' => [null, 'Beyaz Tül Plise Perde: Ölçüye Özel Üretim'],
                'en' => [null, 'White Sheer Pleated Blind: Made to Measure'],
                'de' => [null, 'Weißes Voile-Plissee: nach Maß gefertigt'],
                'fr' => [null, "Store plissé voilage blanc\u{202F}: sur mesure"],
                'nl' => [null, 'Wit vitrage plisségordijn: op maat gemaakt'],
            ],
            'gri-tul-plise-perde' => [
                'tr' => [null, 'Gri Tül Plise Perde: Ölçüye Özel Üretim'],
                'en' => [null, 'Gray Sheer Pleated Blind: Made to Measure'],
                'de' => [null, 'Graues Voile-Plissee: nach Maß gefertigt'],
                'fr' => [null, "Store plissé voilage gris\u{202F}: sur mesure"],
                'nl' => [null, 'Grijs vitrage plisségordijn: op maat gemaakt'],
            ],
            'krem-tul-plise-perde' => [
                'tr' => [null, 'Krem Tül Plise Perde: Ölçüye Özel Üretim'],
                'en' => [null, 'Cream Sheer Pleated Blind: Made to Measure'],
                'de' => [null, 'Cremefarbenes Voile-Plissee: nach Maß gefertigt'],
                'fr' => [null, "Store plissé voilage crème\u{202F}: sur mesure"],
                'nl' => [null, 'Crème vitrage plisségordijn: op maat gemaakt'],
            ],
            'kahverengi-tul-plise-perde' => [
                'tr' => [null, 'Kahverengi Tül Plise Perde: Ölçüye Özel Üretim'],
                'en' => [null, 'Brown Sheer Pleated Blind: Made to Measure'],
                'de' => [null, 'Braunes Voile-Plissee: nach Maß gefertigt'],
                'fr' => [null, "Store plissé voilage marron\u{202F}: sur mesure"],
                'nl' => [null, 'Bruin vitrage plisségordijn: op maat gemaakt'],
            ],
        ],
        'category_id' => [
            'tul-plise-perde' => [
                'tr' => [null, 'Tül Plise Perde: Gün Işığını Yumuşatan Kumaş'],
                'en' => [null, 'Sheer Pleated Blinds: Fabric That Softens Daylight'],
                'de' => [null, 'Voile-Plissees: Stoff für sanft gefiltertes Tageslicht'],
                'fr' => [null, "Stores plissés voilage\u{202F}: un tissu qui adoucit le jour"],
                'nl' => [null, 'Vitrage plisségordijnen: stof die daglicht verzacht'],
            ],
        ],
        'page_id' => [
            'karsilastirmalar' => [
                'tr' => ['Plise Perde vs Perde Karşılaştırmaları', 'Plise Perde vs Perde Karşılaştırmaları: Hangisi Uygun?'],
                'en' => ['Pleated Blind vs Other Blinds: Comparisons', 'Pleated Blind vs Other Blinds: Comparisons at a Glance'],
                'de' => ['Plissee vs. andere Systeme: Vergleiche', 'Plissee vs. andere Systeme: Vergleiche im Überblick'],
                'fr' => ['Store plissé vs autres stores : comparatifs', 'Store plissé vs autres stores : comparatifs détaillés'],
                'nl' => ['Plisségordijn vs. andere gordijnen: vergelijkingen', 'Plisségordijn vs. andere gordijnen: vergelijkingen per type'],
            ],
            'ucgen-ve-trapez-pencere-plise-perde' => [
                'en' => ['Pleated Blind for Triangular and Trapezoid Window', 'Pleated Blind for Triangular and Trapezoid Window: Custom Fit'],
                'fr' => ['Store plissé pour fenêtre triangulaire et trapèze', 'Store plissé pour fenêtre triangulaire et trapèze sur mesure'],
            ],
            'honeycomb-perde-katalog' => [
                'fr' => ['Catalogue de stores plissés nid d’abeille', "Catalogue de stores plissés nid d’abeille\u{202F}: modèles"],
            ],
        ],
        'route_key' => [
            SeoTarget::LEGAL_PREFIX.'order_terms' => [
                'fr' => ['Conditions de commande et de fabrication sur mesure', "Conditions de commande\u{202F}: fabrication sur mesure"],
            ],
            SeoTarget::LEGAL_PREFIX.'return_policy' => [
                'fr' => ['Droit de retour, d’échange et de rétractation', "Retour, échange et rétractation\u{202F}: vos droits"],
            ],
            SeoTarget::LEGAL_PREFIX.'marketing_consent_text' => [
                'de' => ['Einwilligung in elektronische Werbenachrichten', 'Werbeeinwilligung: elektronische Nachrichten'],
                'fr' => ['Consentement aux messages électroniques commerciaux', "Consentement marketing\u{202F}: messages électroniques"],
                'nl' => ['Toestemming voor commerciële elektronische berichten', 'Marketingtoestemming: elektronische berichten'],
            ],
            'page:appointment.request' => [
                'fr' => ['Demande de prise de mesures et de rendez-vous', "Rendez-vous de prise de mesures\u{202F}: demande en ligne"],
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::TITLES as $column => $targets) {
            foreach ($targets as $key => $titles) {
                $value = $column === 'route_key' ? $key : DB::table('slugs')->where('locale', 'tr')->where('slug', $key)->value($column);

                if ($value === null) {
                    continue;
                }

                foreach ($titles as $locale => [$found, $title]) {
                    $this->write($column, $value, $locale, $found, $title);
                }
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // The previous titles repeated the page heading; nothing is restored.
    }

    private function write(string $column, int|string $value, string $locale, ?string $found, string $title): void
    {
        if (! DB::table('locales')->where('code', $locale)->exists()) {
            return;
        }

        $row = DB::table('seo_metadata')->where($column, $value)->where('locale', $locale);
        $current = (clone $row)->value('meta_title');
        $current = is_string($current) && trim($current) !== '' ? trim($current) : null;

        if ($current !== $found) {
            return;
        }

        if ((clone $row)->exists()) {
            $row->update(['meta_title' => $title, 'updated_at' => now()]);

            return;
        }

        DB::table('seo_metadata')->insert([$column => $value, 'locale' => $locale, 'meta_title' => $title, 'created_at' => now(), 'updated_at' => now()]);
    }
};
