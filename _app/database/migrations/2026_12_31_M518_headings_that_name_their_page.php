<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Headings that open many pages with the same words (Screaming Frog crawl, 15.12.2026; SEO-05c): the "three questions" heading of
 * every comparison page, the preparation heading of every mounting page, the two catalogue headings, the opening heading of the two
 * guides and the "where to start" heading of the two hubs now name their own page, in every language. A heading is changed only while
 * it still reads as seeded; one the editor rewrote in the panel is left as it is. The seed files carry the same words.
 */
return new class extends Migration
{
    /** @var array<string, array<string, array<string, string>>> Turkish page slug => locale => seeded heading => heading that names the page */
    private const array HEADINGS = [
        'braketli-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Braketli Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Bracket Pleated Blind: What to Prepare',
            ],
            'de' => [
                'Das sollten Sie vorbereiten' => 'Plissee mit Winkel: Das sollten Sie vorbereiten',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Plisségordijn met beugels: wat u vooraf klaarlegt',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé à consoles : à préparer avant de commencer',
            ],
        ],
        'duet-perde-katalog' => [
            'tr' => [
                'Düet Perde Nedir?' => 'Düet Perde Nedir, Nasıl Kullanılır?',
                'Kumaş ve Işık Seçenekleri' => 'Düet Perde Kumaş ve Işık Seçenekleri',
            ],
            'en' => [
                'What Is a Duette Blind?' => 'What Is a Duette Blind and How Is It Used?',
                'Fabric and Light Options' => 'Duette Blind Fabric and Light Options',
            ],
            'de' => [
                'Was ist ein Duette-Plissee?' => 'Was ist ein Duette-Plissee und wie wird es genutzt?',
                'Stoff- und Lichtoptionen' => 'Stoff- und Lichtoptionen für Duette-Plissees',
            ],
            'nl' => [
                'Wat is een duettegordijn?' => 'Wat is een duettegordijn en hoe gebruikt u het?',
                'Stof- en lichtopties' => 'Stof- en lichtopties voor duettegordijnen',
            ],
            'fr' => [
                'Qu’est-ce qu’un store plissé duo ?' => 'Qu’est-ce qu’un store plissé duo et comment l’utiliser ?',
                'Tissus et options de lumière' => 'Tissus et options de lumière des stores plissés duo',
            ],
        ],
        'hizmetlerimiz' => [
            'tr' => [
                'Hangisinden Başlamalı?' => 'Hangi Hizmetle Başlamalı?',
            ],
            'en' => [
                'Which One Should You Start With?' => 'Which Service Should You Start With?',
            ],
            'de' => [
                'Womit sollte ich beginnen?' => 'Mit welcher Leistung beginnen?',
            ],
            'nl' => [
                'Waarmee begint u het best?' => 'Met welke dienst begint u het best?',
            ],
            'fr' => [
                'Par où commencer ?' => 'Par quel service commencer ?',
            ],
        ],
        'honeycomb-perde-katalog' => [
            'tr' => [
                'Honeycomb Perde Nedir?' => 'Honeycomb Perde Nedir, Nasıl Kullanılır?',
                'Kumaş ve Işık Seçenekleri' => 'Honeycomb Perde Kumaş ve Işık Seçenekleri',
            ],
            'en' => [
                'What Is a Honeycomb Blind?' => 'What Is a Honeycomb Blind and How Is It Used?',
                'Fabric and Light Options' => 'Honeycomb Blind Fabric and Light Options',
            ],
            'de' => [
                'Was ist ein Wabenplissee?' => 'Was ist ein Wabenplissee und wie wird es genutzt?',
                'Stoff- und Lichtoptionen' => 'Stoff- und Lichtoptionen für Wabenplissees',
            ],
            'nl' => [
                'Wat is een honingraat-plisségordijn?' => 'Wat is een honingraat-plisségordijn en hoe gebruikt u het?',
                'Stof- en lichtopties' => 'Stof- en lichtopties voor honingraat-plisségordijnen',
            ],
            'fr' => [
                'Qu’est-ce qu’un store plissé nid d’abeille ?' => 'Qu’est-ce qu’un store plissé nid d’abeille et comment l’utiliser ?',
                'Tissus et options de lumière' => 'Tissus et options de lumière des stores plissés nid d’abeille',
            ],
        ],
        'kancali-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Kancalı Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Hook Pleated Blind: What to Prepare',
            ],
            'de' => [
                'Das sollten Sie vorbereiten' => 'Plissee mit Haken: Das sollten Sie vorbereiten',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Plisségordijn met haken: wat u vooraf klaarlegt',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé à crochets : à préparer avant de commencer',
            ],
        ],
        'katalog' => [
            'tr' => [
                'Hangisinden Başlamalısınız?' => 'Hangi Katalogla Başlamalı?',
            ],
            'en' => [
                'Which One Should You Start With?' => 'Which Catalog Should You Start With?',
            ],
            'de' => [
                'Womit sollten Sie beginnen?' => 'Mit welchem Katalog beginnen?',
            ],
            'nl' => [
                'Waarmee kunt u het best beginnen?' => 'Met welke catalogus begint u het best?',
            ],
            'fr' => [
                'Par lequel commencer ?' => 'Par quel catalogue commencer ?',
            ],
        ],
        'miknatisli-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Mıknatıslı Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Magnetic Pleated Blind: What to Prepare',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé magnétique : à préparer avant de commencer',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Plisségordijn met magneet: wat u vooraf klaarlegt',
            ],
        ],
        'montaj-rehberi' => [
            'en' => [
                'Before You Start' => 'Preparing for Installation',
            ],
            'fr' => [
                'Avant de commencer' => 'Préparer la pose',
            ],
            'nl' => [
                'Vóór u begint' => 'Voorbereiding op de montage',
            ],
        ],
        'motorlu-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Motorlu Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Motorized Pleated Blind: What to Prepare',
            ],
            'de' => [
                'Das sollten Sie vorbereiten' => 'Motorisiertes Plissee: Das sollten Sie vorbereiten',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Gemotoriseerd plisségordijn: wat u vooraf klaarlegt',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé motorisé : à préparer avant de commencer',
            ],
        ],
        'olcu-rehberi' => [
            'tr' => [
                'Başlamadan Önce' => 'Ölçü Almadan Önce',
            ],
            'en' => [
                'Before You Start' => 'Before You Measure',
            ],
            'de' => [
                'Bevor Sie beginnen' => 'Bevor Sie messen',
            ],
            'fr' => [
                'Avant de commencer' => 'Avant de prendre les mesures',
            ],
            'nl' => [
                'Voordat u begint' => 'Voordat u gaat meten',
            ],
        ],
        'plise-perde-katalog' => [
            'tr' => [
                'Plise Perde Nedir?' => 'Plise Perde Nedir, Nasıl Kullanılır?',
                'Kumaş ve Işık Seçenekleri' => 'Plise Perde Kumaş ve Işık Seçenekleri',
            ],
            'en' => [
                'What Is a Pleated Blind?' => 'What Is a Pleated Blind and How Is It Used?',
                'Fabric and Light Options' => 'Pleated Blind Fabric and Light Options',
            ],
            'de' => [
                'Was ist ein Plissee?' => 'Was ist ein Plissee und wie wird es genutzt?',
                'Stoff- und Lichtoptionen' => 'Stoff- und Lichtoptionen für Plissees',
            ],
            'nl' => [
                'Wat is een plisségordijn?' => 'Wat is een plisségordijn en hoe gebruikt u het?',
                'Stof- en lichtopties' => 'Stof- en lichtopties voor plisségordijnen',
            ],
            'fr' => [
                'Qu’est-ce qu’un store plissé ?' => 'Qu’est-ce qu’un store plissé et comment l’utiliser ?',
                'Tissus et options de lumière' => 'Tissus et options de lumière des stores plissés',
            ],
        ],
        'plise-perde-vs-dikey-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Dikey Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Vertical Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Vertikal-Plissee?',
            ],
            'fr' => [
                'Le choix en trois questions' => 'Le choix en trois questions : store plissé ou store vertical ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of verticaal plissé?',
            ],
        ],
        'plise-perde-vs-duet-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Duet Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Duette Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Duette-Plissee?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou store plissé duo ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of Duette-plissé?',
            ],
        ],
        'plise-perde-vs-fon-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Fon Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Curtain?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Gardine?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou rideau ?',
            ],
            'nl' => [
                'Kiezen met drie vragen' => 'Kiezen met drie vragen: plisségordijn of gordijnen?',
            ],
        ],
        'plise-perde-vs-honeycomb-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Honeycomb (Petek) Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Honeycomb Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Wabenplissee?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou store plissé nid d\'abeille ?',
            ],
            'nl' => [
                'Kiezen met drie vragen' => 'Kiezen met drie vragen: plisségordijn of honingraat-plissé?',
            ],
        ],
        'plise-perde-vs-jaluzi-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Jaluzi Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Venetian Blind?',
            ],
            'de' => [
                'Entscheidung in drei Fragen' => 'Entscheidung in drei Fragen: Plissee oder Jalousie?',
            ],
            'fr' => [
                'Trois questions pour choisir' => 'Trois questions pour choisir : store plissé ou store à lamelles ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of jaloezie?',
            ],
        ],
        'plise-perde-vs-japon-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Japon (Panel) Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Panel Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Panel-Plissee?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou store plissé panneau ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of paneel-plissé?',
            ],
        ],
        'plise-perde-vs-karartma-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Karartma Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Blackout Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Blackout-Plissee?',
            ],
            'fr' => [
                'Le choix en trois questions' => 'Le choix en trois questions : store plissé ou store occultant ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of blackout-gordijn?',
            ],
        ],
        'plise-perde-vs-kruvaze-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Kruvaze Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Kruvaze Curtain?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Kruvaze-Vorhang?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou rideau kruvaze ?',
            ],
            'nl' => [
                'Kiezen met drie vragen' => 'Kiezen met drie vragen: plisségordijn of kruvaze-gordijn?',
            ],
        ],
        'plise-perde-vs-plise-sineklik' => [
            'tr' => [
                'Üç Soruda Karar' => 'Üç Soruda Karar: Plise Perde mi, Plise Sineklik mi?',
            ],
            'de' => [
                'Entscheidung in drei Fragen' => 'Entscheidung in drei Fragen: Plissee oder Insektenschutz-Plissee?',
            ],
        ],
        'plise-perde-vs-rustik-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Rustik Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Rustic Curtain?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Rustik-Vorhang?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou rideau rustique ?',
            ],
            'nl' => [
                'Kiezen met drie vragen' => 'Kiezen met drie vragen: plisségordijn of rustiek gordijn?',
            ],
        ],
        'plise-perde-vs-screen-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Screen Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Screen Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Screen-Plissee?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou store screen ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of screen-plissé?',
            ],
        ],
        'plise-perde-vs-silhouette-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Silhouette Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Silhouette Shade?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Silhouette-Shade?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou store Silhouette ?',
            ],
            'nl' => [
                'Kiezen met drie vragen' => 'Kiezen met drie vragen: plisségordijn of Silhouette-gordijn?',
            ],
        ],
        'plise-perde-vs-stor-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Stor Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Roller Blind?',
            ],
            'de' => [
                'Entscheidung in drei Fragen' => 'Entscheidung in drei Fragen: Plissee oder Rollo?',
            ],
            'fr' => [
                'Trois questions pour choisir' => 'Trois questions pour choisir : store plissé ou store enrouleur ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of rolgordijn?',
            ],
        ],
        'plise-perde-vs-tul-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Tül Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Sheer Curtain?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Stores?',
            ],
            'fr' => [
                'Choisir en trois questions' => 'Choisir en trois questions : store plissé ou store voilage ?',
            ],
            'nl' => [
                'Kiezen met drie vragen' => 'Kiezen met drie vragen: plisségordijn of stores?',
            ],
        ],
        'plise-perde-vs-zebra-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Zebra Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Zebra Blind?',
            ],
            'de' => [
                'Entscheidung in drei Fragen' => 'Entscheidung in drei Fragen: Plissee oder Zebra-Plissee?',
            ],
            'fr' => [
                'Trois questions pour choisir' => 'Trois questions pour choisir : store plissé ou store zèbre ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of zebra-gordijn?',
            ],
        ],
        'plise-perde-vs-zip-perde' => [
            'tr' => [
                'Üç Soruda Tercih' => 'Üç Soruda Tercih: Plise Perde mi, Zip Perde mi?',
            ],
            'en' => [
                'Choosing in Three Questions' => 'Choosing in Three Questions: Pleated Blind or Zip Blind?',
            ],
            'de' => [
                'Die Wahl in drei Fragen' => 'Die Wahl in drei Fragen: Plissee oder Zip-Plissee?',
            ],
            'fr' => [
                'Le choix en trois questions' => 'Le choix en trois questions : store plissé ou store zip ?',
            ],
            'nl' => [
                'Kiezen in drie vragen' => 'Kiezen in drie vragen: plisségordijn of zip-plissé?',
            ],
        ],
        'portrayli-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Portraylı Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Portrait Pleated Blind: What to Prepare',
            ],
            'de' => [
                'Das sollten Sie vorbereiten' => 'Plissee mit Portrait: Das sollten Sie vorbereiten',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Plisségordijn met portrait: wat u vooraf klaarlegt',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé portrait : à préparer avant de commencer',
            ],
        ],
        'vidali-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Vidalı Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Screwed Pleated Blind: What to Prepare',
            ],
            'de' => [
                'Das sollten Sie vorbereiten' => 'Plissee mit Schrauben: Das sollten Sie vorbereiten',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Plisségordijn met schroeven: wat u vooraf klaarlegt',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé vissé : à préparer avant de commencer',
            ],
        ],
        'yapiskanli-plise-perde' => [
            'tr' => [
                'Başlamadan Önce Hazırlanacaklar' => 'Yapışkanlı Plise Perde İçin Hazırlanacaklar',
            ],
            'en' => [
                'What to Prepare Before You Start' => 'Adhesive Pleated Blind: What to Prepare',
            ],
            'de' => [
                'Das sollten Sie vorbereiten' => 'Plissee mit Klebeband: Das sollten Sie vorbereiten',
            ],
            'nl' => [
                'Wat u vooraf klaarlegt' => 'Plisségordijn met tape: wat u vooraf klaarlegt',
            ],
            'fr' => [
                'À préparer avant de commencer' => 'Store plissé adhésif : à préparer avant de commencer',
            ],
        ],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::HEADINGS as $slug => $locales) {
                $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', $slug)->whereNotNull('page_id')->value('page_id');

                if ($pageId === null) {
                    continue;
                }

                foreach ($locales as $locale => $headings) {
                    $this->rename((int) $pageId, $locale, $headings);
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array<string, string>  $headings
     */
    private function rename(int $pageId, string $locale, array $headings): void
    {
        $row = DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'content_blocks']);
        $document = $row === null ? null : json_decode((string) $row->content_blocks, true);

        if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
            return;
        }

        $changed = false;

        foreach ($document['blocks'] as $index => $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'heading' && is_string($block['text'] ?? null) && isset($headings[$block['text']])) {
                $document['blocks'][$index]['text'] = $headings[$block['text']];
                $changed = true;
            }
        }

        if ($changed) {
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
    }

    /** Forward only: the editor may change any heading in the panel. */
    public function down(): void {}
};
