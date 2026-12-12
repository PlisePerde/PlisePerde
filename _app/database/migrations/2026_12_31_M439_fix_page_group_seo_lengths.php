<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings the search titles and descriptions of the information, guide, FAQ, help, corporate and storefront utility pages (contact,
 * site map, measuring appointment, dealer application) to the house rules: a title of 30 to 55 characters and a description of 140
 * to 155, both opening with the page name. A page row is missing for the pages whose texts used to be composed on the fly, so it is
 * created; a row that already fits (an editor may have corrected it) is never overwritten. The four code-defined pages keep their
 * texts under the `page:{key}` fixed-route key, edited in the admin panel under SEO and search.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    /** @var list<array{string, string, string, string}> */
    private const array TEXTS = [
        ['page:appointment.request', 'de', 'Aufmaß- und Terminanfrage | Plise Perde', 'Aufmaß- und Terminanfrage: vereinbaren Sie einen Aufmaßtermin bei Ihnen zu Hause oder im Betrieb; unser Team misst Ihre Fenster vor Ort aus.'],
        ['page:appointment.request', 'en', 'Measurement and Appointment Request | Plise Perde', 'Measurement and Appointment Request: request a measuring appointment at home or work; our team measures your windows on site so you can order safely.'],
        ['page:appointment.request', 'fr', 'Demande de prise de mesures et de rendez-vous', "Demande de prise de mesures et de rendez-vous\u{202F}: demandez un rendez-vous de mesure chez vous ou au bureau ; notre équipe mesure vos fenêtres sur place."],
        ['page:appointment.request', 'nl', 'Inmeten of afspraak aanvragen | Plise Perde', 'Inmeten of afspraak aanvragen: vraag een meetafspraak aan bij u thuis of op uw werk; ons team meet uw ramen ter plekke op zodat u met vertrouwen bestelt.'],
        ['page:appointment.request', 'tr', 'Ölçüm ve Randevu Talebi | Plise Perde', 'Ölçüm ve Randevu Talebi: evinize veya iş yerinize ölçüm randevusu talep edin; ekibimiz pencerelerinizi yerinde ölçsün, siz de doğru ölçüyle sipariş verin.'],
        ['page:contact', 'de', 'Kontakt: Telefon, WhatsApp und E-Mail', 'Kontakt: erreichen Sie uns gern per Telefon, WhatsApp oder E-Mail. Adresse, Kartenstandort und Öffnungszeiten unseres Showrooms finden Sie hier.'],
        ['page:contact', 'en', 'Contact: Phone, WhatsApp and Email', 'Contact: reach us by phone, WhatsApp or email. Our showroom address, map location and opening hours are all listed below on this contact page.'],
        ['page:contact', 'fr', 'Contact : téléphone, WhatsApp et e-mail', "Contact\u{202F}: contactez-nous par téléphone, WhatsApp ou e-mail. L’adresse, le plan d’accès et les horaires de notre showroom figurent sur cette page."],
        ['page:contact', 'nl', 'Contact: telefoon, WhatsApp en e-mail', 'Contact: bereik ons per telefoon, WhatsApp of e-mail. Het adres, de kaartlocatie en de openingstijden van onze showroom vindt u ook hieronder.'],
        ['page:contact', 'tr', 'İletişim: Telefon, WhatsApp ve E-posta ile Ulaşın', 'İletişim: telefon, WhatsApp veya e-posta ile bize ulaşın; showroomumuzun adresi, harita konumu ve çalışma saatleri bu sayfada yer almaktadır.'],
        ['page:dealer.application', 'de', 'Händlerbewerbung | Plise Perde', 'Händlerbewerbung: bewerben Sie sich für unser Händlernetz für Plissees nach Maß: Formular ausfüllen, wir prüfen Ihre Angaben und melden uns zeitnah.'],
        ['page:dealer.application', 'en', 'Dealer Application | Plise Perde', 'Dealer Application: apply to join our pleated blind dealer network: fill in the form and we will review your details and reply as soon as possible.'],
        ['page:dealer.application', 'fr', 'Candidature revendeur | Plise Perde', "Candidature revendeur\u{202F}: postulez pour rejoindre notre réseau de revendeurs de stores plissés sur mesure : remplissez le formulaire, réponse rapide."],
        ['page:dealer.application', 'nl', 'Dealeraanvraag: word dealer van plisségordijnen', 'Dealeraanvraag: meld u aan voor ons dealernetwerk voor plissé op maat: vul het formulier in en wij beoordelen uw gegevens en reageren zo snel mogelijk.'],
        ['page:dealer.application', 'tr', 'Bayi Başvurusu: Plise Perde Bayiliği İçin Başvurun', 'Bayi Başvurusu: plise perde bayilik ağımıza katılmak için başvuru formunu doldurun; bilgilerinizi inceleyip size en kısa sürede geri dönüş yapalım.'],
        ['page:site-map', 'de', 'Sitemap: alle Seiten des Shops im Überblick', 'Sitemap: alle Seiten des Shops an einem Ort: Produktkategorien, Services, Ratgeber, Unternehmensseiten, Richtlinien und Verträge im Überblick.'],
        ['page:site-map', 'en', 'Site Map: Every Page of the Shop in One Place', 'Site Map: every page of the shop in one place: product categories, services, guides, corporate pages, policies and contracts are listed here.'],
        ['page:site-map', 'fr', 'Plan du Site : toutes les pages de la boutique', "Plan du Site\u{202F}: toutes les pages de la boutique au même endroit : catégories de produits, services, guides, pages d’entreprise, politiques et contrats."],
        ['page:site-map', 'nl', 'Sitemap: alle pagina’s van de winkel op één plek', 'Sitemap: alle pagina’s van de winkel op één plek: productcategorieën, diensten, gidsen, bedrijfspagina’s, beleid en overeenkomsten staan hier.'],
        ['page:site-map', 'tr', 'Site Haritası: Tüm Sayfalar Tek Yerde', 'Site Haritası: mağazadaki tüm sayfalar tek yerde: ürün kategorileri, hizmetler, rehberler, kurumsal sayfalar, politikalar ve sözleşmeler listelenir.'],
        ['bankverbindungen', 'de', 'Bankverbindungen: Zahlung per Überweisung', 'Bankverbindungen: unsere aktuellen Bankverbindungen für Überweisungen mit IBAN und Kontoinhaber. Geben Sie Ihre Bestellnummer als Verwendungszweck an.'],
        ['galerie', 'de', 'Galerie: Bilder von Plissee-Installationen', 'Galerie: Beispielbilder von Plissees, Wabenplissees und Duette-Plissees nach Maß mit Stoff- und Mechanikwahl in verschiedenen Räumen und Wohnbereichen.'],
        ['haeufig-gestellte-fragen', 'de', 'Häufig gestellte Fragen | Plise Perde', 'Häufig gestellte Fragen: Antworten auf häufige Fragen zu Maßplissees, Wabenplissees und Duo-Plissees: Aufmaß, Montage, Pflege, Bestellung und Rückgabe.'],
        ['hilfe', 'de', 'Hilfezentrum: Messen, Montage, Bestellung, Pflege', 'Hilfezentrum: Hilfe zu Aufmaß, Montage, Bestellung, Rückgabe und Pflege; häufige Fragen und unsere Ratgeber finden Sie hier an einer Stelle.'],
        ['kindersicherheit', 'de', 'Kindersicherheit | Plise Perde', 'Kindersicherheit: sicherer Umgang mit Schnüren und Ketten, schnurlose Systeme für Kinderzimmer und Montagehinweise, die kleine Kinder schützen.'],
        ['kundenbewertungen', 'de', 'Kundenbewertungen | Plise Perde', 'Kundenbewertungen: verifizierte Bewertungen von Kunden, die bei uns bestellt haben. Jede Bewertung wird moderiert, Gegenleistungen gibt es nicht.'],
        ['messanleitung', 'de', 'Messanleitung für Plissees | Plise Perde', 'Messanleitung für Plissees: so messen Sie Ihr Fenster Schritt für Schritt für ein Maßplissee aus; Glasleisten- oder Wandmontage und häufige Fehler.'],
        ['montageanleitung', 'de', 'Montageanleitung für Plissees | Plise Perde', 'Montageanleitung für Plissees: so montieren Sie ein Plissee Schritt für Schritt: je nach Montageart mit Schrauben oder Klebesystem, plus Werkzeugliste.'],
        ['nachhaltigkeit', 'de', 'Nachhaltigkeit: unser Ansatz für die Umwelt', 'Nachhaltigkeit: wie die Fertigung nach Maß Abfall vermeidet, und unser Ansatz bei recycelbaren Materialien und langlebigen Plissees im Überblick.'],
        ['partnerprogramm', 'de', 'Plissee-Partnerprogramm und Zusammenarbeit', 'Plissee-Partnerprogramm: Bewerbungsschritte, benötigte Angaben und Ablauf der Zusammenarbeit für den Einstieg in unser Händlernetz für Plissees nach Maß.'],
        ['plissee-arten', 'de', 'Plissee-Arten und ihre Unterschiede im Überblick', 'Plissee-Arten: Standard-, Verdunkelungs-, Tag-und-Nacht-, Waben-, Duette- und Glasbalkon-Plissee im Vergleich: Licht, Dämmung und Bedienung.'],
        ['plissee-eigenschaften', 'de', 'Eigenschaften von Plissees: Stoff, Licht, Montage', 'Eigenschaften von Plissees: Stoffaufbau, Lichtsteuerung, Bedienung von oben und unten, Montageoptionen und Maßanfertigung von Plissees im Überblick.'],
        ['plissee-farben', 'de', 'Plissee-Farben und Farbwahl: der Ratgeber', 'Plissee-Farben: wie wählen Sie Profil- und Stofffarbe beim Plissee richtig aus? So wirken Rahmen, Raumlicht und Stoff; bestellen Sie ein Stoffmuster.'],
        ['plissee-modelle', 'de', 'Plissee-Modelle: Stoff, System und Montage im Vergleich', 'Plissee-Modelle: vergleichen Sie Plissee-Modelle nach Stoffart, System und Montageart und wählen Sie das passende Modell für Ihr Fenster aus.'],
        ['plissee-preise', 'de', 'Plissee-Preise: Was bestimmt den Preis?', 'Plissee-Preise: der Plissee-Preis hängt von Maß, Stoff und Optionen ab. Erfahren Sie, woraus er sich zusammensetzt und wie Sie Angebote fair vergleichen.'],
        ['plissee-preisrechner', 'de', 'Plissee-Preisrechner: Preis nach Maß berechnen', 'Plissee-Preisrechner: der Preis richtet sich nach Breite und Höhe. Erfahren Sie, wie Maße angegeben und gerundet werden und wie die Quadratmeterregel gilt.'],
        ['referenzen', 'de', 'Referenzen: Unternehmensprojekte und Kunden', 'Referenzen: Plissees nach Maß für Wohnungen, Büros, Hotels, Schulen und Gesundheitseinrichtungen; so laufen Projekte und Großbestellungen ab.'],
        ['ueber-uns', 'de', 'Über uns: Plissees nach Maß vom Hersteller', 'Über uns: Plissees nach Maß: so arbeiten wir vom Aufmaß bis zur Bestellung, was uns ausmacht, wofür wir stehen und wie Sie uns schnell erreichen.'],
        ['unternehmen', 'de', 'Unternehmen: Firmeninformationen und Dokumente', 'Unternehmen: über uns, Referenzen, Nachhaltigkeit, Kindersicherheit, Partnerprogramm, Kundenservice und Kontakt erreichen Sie über diese Seite.'],
        ['about-us', 'en', 'About Us: Made-to-Measure Pleated Blinds', 'About Us: made-to-measure pleated blinds: learn how we work from measurement to order, what we make and how you can reach our whole team quickly.'],
        ['bank-accounts', 'en', 'Bank Account Details: Bank Transfer', 'Bank Account Details: our current bank account details for bank transfer and EFT payments, with IBAN and holder. Add your order number to the transfer.'],
        ['child-safety', 'en', 'Child Safety: Safe Use of Cords and Chains', "Child Safety: safe use of products with cords and chains, cordless systems for children's rooms and mounting advice to keep small children safe."],
        ['corporate', 'en', 'Corporate: Company Information and Documents', 'Corporate: reach our about, references, sustainability, child safety, dealership, customer service and contact pages from the corporate page.'],
        ['customer-reviews', 'en', 'Customer Reviews | Plise Perde', 'Customer Reviews: verified reviews from customers who have placed an order. Every review is moderated and none is paid for with an incentive.'],
        ['dealership', 'en', 'Pleated Blind Dealership and Partnership', 'Pleated Blind Dealership: application steps, details we ask for and the partnership process for joining our made-to-measure pleated blind dealer network.'],
        ['frequently-asked-questions', 'en', 'Frequently Asked Questions | Plise Perde', 'Frequently Asked Questions: answers on made-to-measure pleated, honeycomb and duette blinds: measuring, mounting, care, ordering and returns.'],
        ['gallery', 'en', 'Gallery: Pleated Blind Installation Photos', 'Gallery: example photos of custom-size pleated, honeycomb and duette blind installations, with fabric and mechanism choices in different spaces.'],
        ['help-centre', 'en', 'Help Centre: Measuring, Fitting, Orders and Care', 'Help Centre: get help with measuring, fitting, ordering, returns and care; find the answers to common questions and our guides in one place.'],
        ['installation-guide', 'en', 'Installation Guide for Pleated Blinds | Plise Perde', 'Installation Guide for Pleated Blinds: learn how to fit a pleated blind step by step for screw and adhesive mounts, with the tools you need.'],
        ['measuring-guide', 'en', 'Measuring Guide for Pleated Blinds | Plise Perde', 'Measuring Guide for Pleated Blinds: learn how to measure your window step by step for a made-to-measure blind, inside and outside mounts and common errors.'],
        ['pleated-blind-colors', 'en', 'Pleated Blind Colors and How to Choose Them', 'Pleated Blind Colors: how do you choose the profile and fabric colour of a pleated blind? See how frames, room light and fabric affect it; order a swatch.'],
        ['pleated-blind-features', 'en', 'Pleated Blind Features: Fabric, Light, Mounting', 'Pleated Blind Features: learn about the fabric structure, light control, top-down use, mounting options and made-to-measure production of pleated blinds.'],
        ['pleated-blind-models', 'en', 'Pleated Blind Models: Fabric, System and Installation', 'Pleated Blind Models: compare pleated blind models by fabric type, system and installation method, then choose the one that suits your window.'],
        ['pleated-blind-price-calculator', 'en', 'Pleated Blind Price Calculator: Price by Size', "Pleated Blind Price Calculator: a pleated blind's price depends on its width and height. Learn how to give your size, how rounding works and the m² rule."],
        ['pleated-blind-prices', 'en', 'Pleated Blind Prices: What Sets the Price?', 'Pleated Blind Prices: pleated blind prices depend on size, fabric and options. Learn what the price consists of and how to compare offers fairly.'],
        ['pleated-blind-types', 'en', 'Pleated Blind Types and Differences: Which Fits?', 'Pleated Blind Types: compare plain, blackout, day-and-night, honeycomb, duet and glazed balcony pleated blinds by light, insulation and use.'],
        ['references', 'en', 'References: Corporate Projects and Clients', 'References: made-to-measure pleated blinds for homes, offices, hotels, schools and healthcare facilities; how projects and bulk orders work.'],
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
