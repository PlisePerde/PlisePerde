<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings the search titles and descriptions of the information, guide, FAQ, help, corporate and storefront utility pages (contact,
 * site map, measuring appointment, dealer application) to the house rules: a title of 30 to 55 characters and a description of 140
 * to 155, both opening with the page name. A page row is missing for the pages whose texts used to be composed on the fly, so it is
 * created (second half of the list, split from M439 to keep each step small); a row that already fits (an editor may have corrected it) is never overwritten. The four code-defined pages keep their
 * texts under the `page:{key}` fixed-route key, edited in the admin panel under SEO and search.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    /** @var list<array{string, string, string, string}> */
    private const array TEXTS = [
        ['sustainability', 'en', 'Sustainability: Our Environmental Approach', 'Sustainability: how made-to-measure production reduces waste, and our approach to recyclable materials and long-lasting pleated blinds, in detail.'],
        ['a-propos', 'fr', 'À propos : stores plissés sur mesure', "À propos\u{202F}: stores plissés sur mesure : notre façon de travailler, de la prise de mesures à la commande, et comment nous joindre très rapidement."],
        ['aide', 'fr', 'Centre d’aide : mesure, pose, commande et retours', "Centre d’aide\u{202F}: de l’aide pour la prise de mesures, la pose, la commande, les retours et l’entretien ; questions fréquentes et guides au même endroit."],
        ['avis-clients', 'fr', 'Avis clients : avis vérifiés et modérés', "Avis clients\u{202F}: avis vérifiés de clients ayant passé commande chez nous. Chaque avis est modéré et aucune contrepartie n’est offerte en échange."],
        ['calculateur-prix-store-plisse', 'fr', 'Calculateur de prix de store plissé sur mesure', "Calculateur de prix de store plissé\u{202F}: le prix d’un store plissé dépend de sa largeur et de sa hauteur ; voyez comment saisir vos dimensions et l’arrondi."],
        ['concession', 'fr', 'Concession de stores plissés : devenir revendeur', "Concession de stores plissés\u{202F}: étapes de candidature, informations demandées et déroulement du partenariat pour rejoindre notre réseau de revendeurs."],
        ['coordonnees-bancaires', 'fr', 'Coordonnées bancaires : paiement par virement', "Coordonnées bancaires\u{202F}: nos coordonnées bancaires actuelles pour les virements, avec IBAN et titulaire du compte. Indiquez votre numéro de commande."],
        ['couleurs-stores-plisses', 'fr', 'Couleurs de stores plissés : guide de choix', "Couleurs de stores plissés\u{202F}: comment choisir la couleur du profilé et du tissu d’un store plissé ? Cadre, lumière et tissu ; demandez un échantillon."],
        ['durabilite', 'fr', 'Durabilité : notre approche environnementale', "Durabilité\u{202F}: comment la fabrication sur mesure réduit les déchets, et notre approche des matériaux recyclables et des stores plissés durables."],
        ['entreprise', 'fr', 'Entreprise : informations et documents', "Entreprise\u{202F}: accédez depuis la page Entreprise à nos pages À propos, références, durabilité, sécurité des enfants, concession, service client et contact."],
        ['foire-aux-questions', 'fr', 'Questions fréquentes | Plise Perde', "Questions fréquentes\u{202F}: réponses aux questions courantes sur les stores plissés, nid d’abeille et duo : mesure, pose, entretien, commande et retours."],
        ['galerie', 'fr', 'Galerie : photos de stores plissés posés', "Galerie\u{202F}: photos d’exemples de stores plissés, nid d’abeille et duo sur mesure, avec différents choix de tissu et de mécanisme selon les pièces."],
        ['guide-de-mesure', 'fr', 'Guide de mesure des stores plissés | Plise Perde', "Guide de mesure des stores plissés\u{202F}: mesurez votre fenêtre pas à pas pour un store sur mesure : pose en tableau ou en applique, erreurs courantes."],
        ['guide-de-pose', 'fr', 'Guide de pose des stores plissés | Plise Perde', "Guide de pose des stores plissés\u{202F}: posez un store plissé pas à pas selon le type de fixation, vissée ou adhésive, avec les outils nécessaires."],
        ['modeles-de-stores-plisses', 'fr', 'Modèles de stores plissés : tissu, système et pose', "Modèles de stores plissés\u{202F}: comparez les modèles de stores plissés selon le tissu, le système et la pose, puis choisissez celui de votre fenêtre."],
        ['prix-stores-plisses', 'fr', 'Prix des stores plissés : ce qui fait le prix', "Prix des stores plissés\u{202F}: le prix d’un store plissé dépend des dimensions, du tissu et des options. Voyez sa composition et comparez les offres."],
        ['references', 'fr', 'Références : projets d’entreprise et clients', "Références\u{202F}: stores plissés sur mesure pour logements, bureaux, hôtels, écoles et établissements de santé ; déroulement des projets et commandes groupées."],
        ['securite-des-enfants', 'fr', 'Sécurité des enfants | Plise Perde', "Sécurité des enfants\u{202F}: utilisation sûre des produits à cordons et chaînettes, systèmes sans cordon pour les chambres d’enfant et conseils de pose."],
        ['store-plisse-caracteristiques', 'fr', 'Caractéristiques du store plissé : tissu et pose', "Caractéristiques du store plissé\u{202F}: découvrez la structure du tissu, la gestion de la lumière, la manœuvre haut-bas, les types de pose et la fabrication."],
        ['types-de-stores-plisses', 'fr', 'Types de stores plissés et leurs différences', "Types de stores plissés\u{202F}: plissé classique, occultant, jour-nuit, nid d’abeille, duo et balcon vitré : lumière, isolation et usage comparés."],
        ['bankrekeningen', 'nl', 'Bankrekeningen: betalen per overschrijving', 'Bankrekeningen: onze actuele bankrekeningen voor overschrijvingen, met IBAN en naam van de rekeninghouder. Vermeld uw bestelnummer bij de betaling.'],
        ['bedrijf', 'nl', 'Bedrijf: bedrijfsinformatie en documenten', 'Bedrijf: bereik via de bedrijfspagina onze pagina’s over ons, referenties, duurzaamheid, kindveiligheid, dealerschap, klantenservice en contact.'],
        ['dealerschap', 'nl', 'Plissé-dealerschap en samenwerking', 'Plissé-dealerschap: aanmeldstappen, gevraagde gegevens en het samenwerkingsproces om aan te sluiten bij ons dealernetwerk voor plissé op maat.'],
        ['duurzaamheid', 'nl', 'Duurzaamheid: onze aanpak van het milieu', 'Duurzaamheid: hoe productie op maat afval vermindert, en onze aanpak van recyclebare materialen en duurzame plisségordijnen in detail uitgelegd.'],
        ['galerij', 'nl', 'Galerij: foto’s van geplaatste plissé', 'Galerij: voorbeeldfoto’s van plissé, honingraat en duette op maat, met keuzes voor stof en mechanisme in verschillende ruimtes en woonsituaties.'],
        ['hulp', 'nl', 'Helpcentrum: meten, monteren, bestellen en onderhoud', 'Helpcentrum: hulp bij meten, monteren, bestellen, retourneren en onderhoud; veelgestelde vragen en onze gidsen vindt u hier allemaal op één plek.'],
        ['kindveiligheid', 'nl', 'Kindveiligheid: veilig gebruik van koorden', 'Kindveiligheid: veilig gebruik van producten met koorden en kettingen, koordloze systemen voor kinderkamers en montageadvies voor kleine kinderen.'],
        ['klantbeoordelingen', 'nl', 'Klantbeoordelingen | Plise Perde', 'Klantbeoordelingen: geverifieerde beoordelingen van klanten die hebben besteld. Elke beoordeling wordt gemodereerd en er is geen beloning voor.'],
        ['meetgids', 'nl', 'Meetgids voor plisségordijnen | Plise Perde', 'Meetgids voor plisségordijnen: lees stap voor stap hoe u uw raam opmeet voor een maatgemaakt plissé, montage in of op het kozijn en veelgemaakte fouten.'],
        ['montagehandleiding', 'nl', 'Montagehandleiding voor plisségordijnen | Plise Perde', 'Montagehandleiding voor plisségordijnen: monteer een plisségordijn stap voor stap per montagetype, met schroeven of plakstrips en praktische tips.'],
        ['over-ons', 'nl', 'Over ons: plisségordijnen op maat', 'Over ons: plisségordijnen op maat: zo werken wij van opmeten tot bestelling, waar wij voor staan, wat wij maken en hoe u ons snel en direct bereikt.'],
        ['plissegordijn-eigenschappen', 'nl', 'Eigenschappen van plisségordijnen: stof en licht', 'Eigenschappen van plisségordijnen: lees over stofopbouw, lichtregeling, bediening van boven en onder, montage en maatwerk van plisségordijnen.'],
        ['plissegordijn-kleuren', 'nl', 'Kleuren van plisségordijnen kiezen: de gids', 'Kleuren van plisségordijnen: hoe kiest u de profiel- en stofkleur van een plisségordijn? Lees hoe kozijn, licht en stof werken en bestel een stofmonster.'],
        ['plissegordijn-modellen', 'nl', 'Plisségordijn modellen: stof, systeem en montage kiezen', 'Plisségordijn modellen: vergelijk plisségordijn modellen op stoftype, systeem en montagewijze en kies het model dat bij uw raam en uw woning past.'],
        ['plissegordijn-prijscalculator', 'nl', 'Prijscalculator voor plisségordijnen: op maat', 'Prijscalculator voor plisségordijnen: de prijs hangt af van breedte en hoogte. Lees hoe u maten opgeeft, hoe er wordt afgerond en wat de m²-regel is.'],
        ['plissegordijn-prijzen', 'nl', 'Prijzen van plisségordijnen: wat bepaalt de prijs', 'Prijzen van plisségordijnen: de prijs van een plisségordijn hangt af van maat, stof en opties. Lees waaruit de prijs bestaat en hoe u vergelijkt.'],
        ['referenties', 'nl', 'Referenties: bedrijfsprojecten en klanten', 'Referenties: plissé op maat voor woningen, kantoren, hotels, scholen en zorginstellingen; zo verlopen onze projecten en ook grote bestellingen.'],
        ['soorten-plissegordijnen', 'nl', 'Soorten plisségordijnen en hun verschillen', 'Soorten plisségordijnen: standaard, verduisterend, dag-en-nacht, honingraat, duet en glazen balkon vergeleken op licht, isolatie en gebruik.'],
        ['vaak-gestelde-vragen', 'nl', 'Veelgestelde vragen | Plise Perde', 'Veelgestelde vragen: antwoorden op veelgestelde vragen over plissé, honingraat en duo gordijnen op maat: meten, montage, onderhoud, bestellen en retour.'],
        ['banka-hesaplari', 'tr', 'Banka Hesap Bilgileri: Havale ve EFT', 'Banka Hesap Bilgileri: havale ve EFT ödemeleri için güncel banka hesaplarımız, IBAN ve hesap sahibi bilgileri. Açıklamaya sipariş numaranızı yazın.'],
        ['cocuk-guvenligi', 'tr', 'Çocuk Güvenliği: Kordonsuz ve Güvenli Perde', 'Çocuk Güvenliği: kordon ve zincirli ürünlerde güvenli kullanım kuralları, çocuk güvenliği için kordonsuz sistemler ve montaj önerilerini öğrenin.'],
        ['galeri', 'tr', 'Galeri: Plise Perde Uygulama Görselleri', 'Galeri: özel ölçü plise, honeycomb ve düet perde uygulamalarından örnek görseller; farklı mekânlarda kumaş ve mekanizma seçimlerini inceleyin.'],
        ['hakkimizda', 'tr', 'Hakkımızda: Ölçüye Özel Plise Perde Üreticisi', 'Hakkımızda: ölçüye özel plise perdeler: ölçüden siparişe nasıl çalıştığımızı, üretim anlayışımızı ve bize nasıl ulaşacağınızı hızlıca öğrenin.'],
        ['kurumsal', 'tr', 'Kurumsal: Şirket Bilgileri ve Belgeler', 'Kurumsal: hakkımızda, referanslar, sürdürülebilirlik, çocuk güvenliği, bayilik, müşteri hizmetleri ve iletişim sayfalarımıza buradan ulaşın.'],
        ['montaj-rehberi', 'tr', 'Plise Perde Montaj Rehberi: Adım Adım Takma', 'Plise Perde Montaj Rehberi: vidalı ve yapışkanlı sistemlerde plise perdeyi adım adım nasıl takarsınız? Gerekli aletler, montaj şekilleri, ipuçları burada.'],
        ['olcu-rehberi', 'tr', 'Plise Perde Ölçü Alma Rehberi: Doğru Ölçü Alın', 'Plise Perde Ölçü Alma Rehberi: ölçüye özel perde için pencerenizi adım adım nasıl ölçeceğinizi, cam içi ve cam dışı montaj farkını ve sık hataları öğrenin.'],
        ['plise-perde-bayilik', 'tr', 'Plise Perde Bayilik ve İş Ortaklığı', 'Plise Perde Bayilik: ölçüye özel plise perde bayilik ağına katılmak için başvuru adımları, istenen bilgiler ve iş ortaklığı sürecinin işleyişi.'],
        ['plise-perde-cesitleri', 'tr', 'Plise Perde Çeşitleri ve Farkları: Hangisi Uygun?', 'Plise Perde Çeşitleri: düz, karartma, gece gündüz, honeycomb, düet ve cam balkon plise perdenin ışık, yalıtım ve kullanım farkları. Uygun çeşidi seçin.'],
        ['plise-perde-fiyat-hesaplama', 'tr', 'Plise Perde Fiyat Hesaplama: Ölçüye Göre Fiyat', 'Plise Perde Fiyat Hesaplama: plise perde fiyatı en ve boy ölçüsüne göre hesaplanır. Ölçünün nasıl verildiğini, yuvarlamayı ve metrekare kuralını öğrenin.'],
        ['plise-perde-fiyatlari', 'tr', 'Plise Perde Fiyatları: Fiyatı Neler Belirler?', 'Plise Perde Fiyatları: plise perde fiyatı ölçüye, kumaşa ve seçeneklere göre değişir. Fiyatın nelerden oluştuğunu ve doğru karşılaştırmayı öğrenin.'],
        ['plise-perde-kullanici-yorumlari', 'tr', 'Müşteri Yorumları | Plise Perde', 'Müşteri Yorumları: plise perde siparişi vermiş müşterilerin doğrulanmış yorumları. Yorumlar moderasyondan geçer, teşvik karşılığı yorum alınmaz.'],
        ['plise-perde-modelleri', 'tr', 'Plise Perde Modelleri: Kumaş, Sistem ve Montaj Seçimi', 'Plise Perde Modelleri: plise perde modellerini kumaş türü, sistem ve montaj şekline göre karşılaştırın; uygun modeli seçip ölçünüze göre sipariş verin.'],
        ['plise-perde-ozellikleri', 'tr', 'Plise Perde Özellikleri: Kumaş, Işık ve Montaj', 'Plise Perde Özellikleri: plise perdenin kumaş yapısını, ışık kontrolünü, üstten alttan kullanımını, montaj seçeneklerini ve ölçüye özel üretimini öğrenin.'],
        ['plise-perde-renkleri', 'tr', 'Plise Perde Renkleri ve Renk Seçimi Rehberi', 'Plise Perde Renkleri: plise perdede profil ve kumaş rengi nasıl seçilir? Çerçeve uyumu, oda ışığı ve kumaş etkisini öğrenin; numuneyle evinizde görün.'],
        ['referanslarimiz', 'tr', 'Referanslarımız: Kurumsal Projeler ve Müşteriler', 'Referanslarımız: konut, ofis, otel, okul ve sağlık kurumları için ölçüye özel plise perde üretimi; proje ve toplu sipariş sürecinin nasıl işlediği.'],
        ['sikca-sorulan-sorular', 'tr', 'Sık Sorulan Sorular | Plise Perde', 'Sık Sorulan Sorular: ölçüye özel plise, honeycomb ve düet perdelerde ölçü alma, montaj, bakım, sipariş ve iade konularında sık sorulan soruların yanıtları.'],
        ['surdurulebilirlik', 'tr', 'Sürdürülebilirlik ve Çevre Yaklaşımımız', 'Sürdürülebilirlik: ölçüye özel üretimle atığı azaltma, geri dönüştürülebilir malzemeler ve uzun ömürlü plise perde yaklaşımımız hakkında bilgi edinin.'],
        ['yardim-merkezi', 'tr', 'Yardım Merkezi: Ölçü, Montaj, Sipariş ve Bakım', 'Yardım Merkezi: ölçü alma, montaj, sipariş, iade ve bakım konularında yardım alın; sık sorulan sorulara ve rehberlere buradan hızlıca ulaşın.'],
    ];

    public function up(): void
    {
        $locales = DB::table('locales')->pluck('code')->all();

        foreach (self::TEXTS as [$ref, $locale, $title, $description]) {
            if (! in_array($locale, $locales, true)) {
                continue;
            }

            if (str_starts_with($ref, 'page:')) {
                $this->apply(['route_key' => $ref], $locale, $title, $description, $this->nameOf($ref, $locale));

                continue;
            }

            $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $ref)->value('page_id');

            if ($pageId !== null) {
                $name = DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->value('title');
                $this->apply(['page_id' => $pageId], $locale, $title, $description, (string) $name);
            }
        }
    }

    public function down(): void
    {
        // The previous texts broke the rules; nothing is restored.
    }

    /**
     * The name a code-defined page opens its texts with: the first words of the stored title (the text before any separator).
     */
    private function nameOf(string $ref, string $locale): string
    {
        foreach (self::TEXTS as [$otherRef, $otherLocale, $title]) {
            if ($otherRef === $ref && $otherLocale === $locale) {
                $parts = preg_split('/\x{202F}?: |, /u', $title) ?: [$title];

                return (string) $parts[0];
            }
        }

        return '';
    }

    /**
     * @param  array<string, int|string>  $target
     */
    private function apply(array $target, string $locale, string $title, string $description, string $name): void
    {
        $query = DB::table('seo_metadata')->where($target)->where('locale', $locale);
        $current = $query->first(['meta_title', 'meta_description']);

        if ($current === null) {
            DB::table('seo_metadata')->insert($target + ['locale' => $locale, 'meta_title' => $title, 'meta_description' => $description, 'created_at' => now(), 'updated_at' => now()]);

            return;
        }

        $changes = [];

        if (! $this->fits((string) $current->meta_title, $name, 30, 55)) {
            $changes['meta_title'] = $title;
        }

        if (! $this->fits((string) $current->meta_description, $name, 140, 155)) {
            $changes['meta_description'] = $description;
        }

        if ($changes !== []) {
            $query->update($changes + ['updated_at' => now()]);
        }
    }

    private function fits(string $text, string $name, int $min, int $max): bool
    {
        $length = mb_strlen($text);

        return $length >= $min && $length <= $max && str_starts_with($text, $name) && ($text === $name || in_array(mb_substr($text, mb_strlen($name), 1), self::SEPARATORS, true));
    }
};
