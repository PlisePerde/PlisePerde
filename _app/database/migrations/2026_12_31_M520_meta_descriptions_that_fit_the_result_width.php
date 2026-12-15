<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Meta descriptions that print wider than a desktop search result (Screaming Frog crawl, 15.12.2026: 153–155 characters cut at
 * 992–1013 px; SEO-11a): fifty descriptions, most of them German and Dutch, whose wide letters pass Google's ~985 px snippet width
 * although they keep to 160 characters. Each is shortened to 140–160 characters that measure at most 965 px at 14 px Arial, and to
 * sentences of at most 16 words (CNT-15). A description is replaced only while it is still the text written before, so one an editor
 * has rewritten since is kept.
 */
return new class extends Migration
{
    /**
     * locale => [description written before => description that fits the result]
     *
     * @var array<string, array<string, string>>
     */
    private const array DESCRIPTIONS = [
        'tr' => [
            'Çalışma Odası Plise Perde: monitör, pencere ve masa konumuna göre ekran yansımasını yumuşatan, görüntülü toplantıda arka planı dengeleyen seçim rehberi.' => 'Çalışma Odası Plise Perde: masa, monitör ve pencere yerleşimine göre seçim rehberi. Perde yansımayı azaltır, görüntülü toplantıda arka planı dengeler.',
        ],
        'en' => [
            'Measurement and Appointment Request: request a measuring appointment at home or work; our team measures your windows on site so you can order safely.' => 'Measurement and Appointment Request: book a measuring visit at home or work. The team measures your windows on site so you can order safely.',
            'Measuring Guide for Pleated Blinds: learn how to measure your window step by step for a made-to-measure blind, inside and outside mounts and common errors.' => 'Measuring Guide for Pleated Blinds: how to measure your window for a made-to-measure blind. Covers inside and outside mounts and common errors.',
        ],
        'de' => [
            'Anthrazit Wabenplissee: eine dunkelgraue Linie mit der Dämmwirkung einer Wabenstruktur. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.' => 'Anthrazit Wabenplissee: dunkelgrau, mit der Dämmwirkung einer Wabenstruktur. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.',
            'Bankverbindungen: unsere aktuellen Bankverbindungen für Überweisungen mit IBAN und Kontoinhaber. Geben Sie Ihre Bestellnummer als Verwendungszweck an.' => 'Bankverbindungen: die aktuellen Konten für Überweisungen, jeweils mit IBAN und Kontoinhaber. Geben Sie die Bestellnummer als Verwendungszweck an.',
            'Blog: Ratgeber zu Auswahl, Aufmaß, Montage, Reparatur und Reinigung von Plissees mit praktischen Tipps zu Gewebe, Mechanik und Pflege für jedes Zuhause.' => 'Blog: Ratgeber zu Auswahl, Aufmaß, Montage, Reparatur und Reinigung von Plissees. Dazu Tipps zu Stoff, Mechanik und Pflege für den Wohnalltag.',
            'Datenschutzerklärung: Wie Daten von Besuchern, Kunden und Nutzern erhoben, geschützt, weitergegeben und gespeichert werden, und welche Rechte Sie haben.' => 'Datenschutzerklärung: wie Daten von Besuchern und Kunden erhoben, geschützt, weitergegeben und gespeichert werden. Dazu Ihre Rechte im Überblick.',
            'Deckenplissee-System: Für Wintergarten, Veranda und Oberlicht. Seitliche Spannschnüre halten den Stoff nah an der Scheibe. Einsatzbereiche und Grenzen.' => 'Deckenplissee-System: Für Wintergarten, Veranda und Oberlicht. Seitliche Spannschnüre halten den Stoff an der Scheibe. Einsatzbereiche und Grenzen.',
            'Fernabsatzvertrag: Fernabsatzbedingungen für Maßanfertigungen, Zahlung, Lieferung, Ausnahme vom Widerruf sowie Rechte von Käufer und Verkäufer im Detail.' => 'Fernabsatzvertrag: Bedingungen für Maßanfertigungen, Zahlung und Lieferung. Dazu die Ausnahme vom Widerruf und die Rechte beider Vertragsparteien.',
            'Galerie: Beispielbilder von Plissees, Wabenplissees und Duette-Plissees nach Maß mit Stoff- und Mechanikwahl in verschiedenen Räumen und Wohnbereichen.' => 'Galerie: Beispielbilder von Plissees, Wabenplissees und Duette-Plissees nach Maß. Stoff- und Mechanikwahl in verschiedenen Räumen der Wohnung.',
            'Grau Wabenplissee: schlichte Farbe mit Wabenstruktur, die Wärmeübertragung an großen Fenstern verlangsamen kann. Nach Maß gefertigt, Preis sofort sichtbar.' => 'Grau Wabenplissee: schlichte Farbe mit Wabenstruktur, die den Wärmeaustausch an großen Fenstern bremsen kann. Nach Maß, Preis sofort sichtbar.',
            'Häufig gestellte Fragen: Antworten auf häufige Fragen zu Maßplissees, Wabenplissees und Duo-Plissees: Aufmaß, Montage, Pflege, Bestellung und Rückgabe.' => 'Häufig gestellte Fragen: Antworten zu Maßplissees, Wabenplissees und Duo-Plissees. Themen sind Aufmaß, Montage, Pflege, Bestellung und Rückgabe.',
            'Horizontales Plissee-System: Der Stoff faltet sich senkrecht und öffnet das Fenster von unten oder von oben. Funktionsweise, geeignete Fenster und Grenzen.' => 'Horizontales Plissee-System: Der Stoff faltet sich senkrecht und gibt das Fenster von unten oder oben frei. Funktionsweise, passende Fenster, Grenzen.',
            'Wie misst man das Fenster für ein Plissee aus, wie wird es montiert und wieder abgenommen? Hier finden Sie die Ratgeber zu Aufmaß, Montage und Ausbau.' => 'Wie misst man das Fenster für ein Plissee aus, wie wird es montiert und wieder abgenommen? Hier stehen die Ratgeber zu Aufmaß, Montage und Ausbau.',
            'Messinformationen: So messen Sie richtig für Maßanfertigungen: Messpunkte, Fehlerrisiko und Verantwortung sowie professionelle Unterstützung beim Aufmaß.' => 'Messinformationen: richtig messen für Maßanfertigungen. Mit Messpunkten, Fehlerrisiko, Verantwortung und fachkundiger Hilfe beim Aufmaß vor Ort.',
            'Montage- und Anwendungsbedingungen: Anforderungen an das Aufmaß, Montagearten, Untergrund, Termine, Schadensmeldung und Kontrolle nach der Montage.' => 'Montage- und Anwendungsbedingungen: Was gilt für Aufmaß, Montageart und Untergrund? Dazu Termine, die Schadensmeldung und die Prüfung danach.',
            'Plissee-Partnerprogramm: Bewerbungsschritte, benötigte Angaben und Ablauf der Zusammenarbeit für den Einstieg in unser Händlernetz für Plissees nach Maß.' => 'Plissee-Partnerprogramm: Bewerbungsschritte, benötigte Angaben und Ablauf der Zusammenarbeit für den Einstieg ins Händlernetz für Maßplissees.',
            'Plissee für Fertighaus: Für Gartenhaus, Bungalow und Bürokabine erklärt der Ratgeber Lichtklasse und Öffnung gegen Sonne, Einblick und Bildschirmblendung.' => 'Plissee für Fertighaus: Gartenhaus, Bungalow und Bürokabine. Der Ratgeber nennt Lichtklasse und Öffnung gegen Sonne, Einblicke und Blendung.',
            'Plissee für Jugendzimmer: Ratgeber zu Spiegelung am Schreibtisch, Verdunklung zur Nacht und Blick vom Nachbarhaus, mit passender Lichtklasse je Problem.' => 'Plissee für Jugendzimmer: Spiegelung am Schreibtisch, Verdunklung zur Nacht, Blick vom Nachbarhaus. Je Problem gibt es die passende Lichtklasse.',
            'Plissee für Kindergarten: Ratgeber zur Wahl eines Plissees nach Maß für Schlafraum, Gruppenraum und Spielsaal, mit Optionen ohne Kordel und Lichtklassen.' => 'Plissee für Kindergarten: Maßplissees für Schlafraum, Gruppenraum und Spielsaal. Ebenso Optionen ohne Kordel und die jeweils passenden Lichtklassen.',
            'Plissee für Schiff: Maßanfertigung für Bullauge, schräge Bordwand und Kabinenfenster; Verdunkelung für den Tagschlaf, Blendschutz in Gemeinschaftsräumen.' => 'Plissee für Schiff: nach Maß für Bullauge, schräge Bordwand und Kabinenfenster. Verdunkelung für den Tagschlaf, Blendschutz in Gemeinschaftsräumen.',
            'Plissee für Schlafzimmer: Der Nach-Maß-Ratgeber erklärt Verdunkelung, Abdunklung und Öffnung nach Straßenlaterne, früher Sonne und der Lage des Bettes.' => 'Plissee für Schlafzimmer: Verdunkelung, Abdunklung und Öffnung im Vergleich. Entscheidend sind Straßenlaterne, frühe Sonne und die Lage des Bettes.',
            'Plissee für Tiny House: Auf kleinem Raum, in dem man schläft, kocht und arbeitet, deckt es schmale, runde und schräge Fenster mit einer Maßanfertigung ab.' => 'Plissee für Tiny House: Hier wird auf kleinem Raum geschlafen, gekocht und gearbeitet. Schmale, runde und schräge Fenster deckt es nach Maß ab.',
            'Plissee mit Magnet: Rahmeneinheit und Stahlfläche, passende Fenster, Montageschritte, häufige Fehler, Abnehmen und Sicherheit im Umgang mit Magneten.' => 'Plissee mit Magnet: Rahmeneinheit und Stahlfläche, passende Fenster und Montageschritte. Hinzu kommen häufige Fehler, Abnehmen und Sicherheit.',
            'Plissee mit Schrauben: Verschrauben an PVC-, Aluminium- und Holzrahmen, richtige Reihenfolge, häufige Fehler samt Lösungen und Spuren nach dem Ausbau.' => 'Plissee mit Schrauben: Verschrauben an PVC-, Aluminium- und Holzrahmen in richtiger Reihenfolge. Auch häufige Fehler und Spuren nach dem Ausbau.',
            'Plissee mit Winkel: Montage an Wand, Decke und feststehendem Glas, Dübelwahl nach Wandart, Montageschritte, häufige Fehler und Spuren nach dem Abbau.' => 'Plissee mit Winkel: Montage an Wand, Decke und festem Glas, Dübel nach Wandart. Ferner die Schritte, häufige Fehler und Spuren nach dem Abbau.',
            'Plissee-Preisrechner: der Preis richtet sich nach Breite und Höhe. Erfahren Sie, wie Maße angegeben und gerundet werden und wie die Quadratmeterregel gilt.' => 'Plissee-Preisrechner: Der Preis richtet sich nach Breite und Höhe. So werden Maße angegeben und gerundet, und so gilt die Quadratmeterregel.',
            'Plissee-Systeme: Horizontal, vertikal, Decke, Kassette, Dreieck, Schräg, rund, oval und zwischen den Scheiben im Vergleich. Finden Sie das passende System.' => 'Plissee-Systeme: horizontal, vertikal, Decke, Kassette, Dreieck, schräg, rund, oval und zwischen den Scheiben im Vergleich. So finden Sie Ihr System.',
            'Rückgabe-, Umtausch- und Widerrufsrecht: Ausnahmen bei Plissees nach Maß, Meldung mangelhafter Produkte und die Fristen für Ihren Antrag im Überblick.' => 'Rückgabe-, Umtausch- und Widerrufsrecht: Ausnahmen bei Plissees nach Maß und Meldung mangelhafter Produkte. Zudem die Fristen für Ihren Antrag.',
            'Vertikales Plissee-System: Der Stoff faltet sich zur Seite und sammelt sich an einem Ende. Funktionsweise und Grenzen bei großen Scheiben und Schiebetüren.' => 'Vertikales Plissee-System: Der Stoff faltet sich zur Seite und sammelt sich an einem Ende. Funktion und Grenzen bei großen Scheiben und Schiebetüren.',
            'Wie baut man ein Plissee aus? Schritte für Systeme mit Schrauben, Klebeband und Haken ohne Schäden am Plissee sowie häufige Fehler und Tipps zum Einbau.' => 'Wie baut man ein Plissee aus? Schritte für Schrauben, Klebeband und Haken, ohne Schaden am Rahmen. Dazu typische Fehler und Tipps zum Einbau.',
            'Wie montiert man ein Plissee? Anzeichnen, Befestigen, Schnur spannen und Probelauf, dazu die Wahl des passenden Typs und Hinweise zur Schnursicherheit.' => 'Wie montiert man ein Plissee? Anzeichnen, Befestigen, Schnur spannen und Probelauf, dazu die Wahl des Typs und Hinweise zur Schnursicherheit.',
            'Wie misst man ein Plissee? Messen Sie die Glasfläche an drei Linien mit dem Metallbandmaß und erfahren Sie, welche Werte bei Glasbalkon und PVC zählen.' => 'Wie misst man ein Plissee? Die Glasfläche wird an drei Linien mit dem Metallbandmaß gemessen. Hier steht, was bei Glasbalkon und PVC-Fenster zählt.',
            'Wie wählt man Plissee-Stoff? Lichtfilternd, Dimout und Blackout im Vergleich, Wabenstruktur, Wahl nach Raum und Fensterrichtung sowie Test mit Stoffmuster.' => 'Wie wählt man Plissee-Stoff? Lichtfilternd, Dimout und Blackout im Vergleich, Wabenstruktur, Wahl nach Raum und Fensterlage, Test mit Stoffmuster.',
        ],
        'fr' => [
            "Références\u{202F}: stores plissés sur mesure pour logements, bureaux, hôtels, écoles et établissements de santé ; déroulement des projets et commandes groupées." => "Références\u{202F}: stores plissés sur mesure pour logements, bureaux, hôtels, écoles et centres de soins. Déroulement des projets et commandes groupées.",
            "Demande de prise de mesures et de rendez-vous\u{202F}: demandez un rendez-vous de mesure chez vous ou au bureau ; notre équipe mesure vos fenêtres sur place." => "Demande de prise de mesures et de rendez-vous\u{202F}: fixez une visite chez vous ou au bureau. L’équipe relève les dimensions de vos fenêtres sur place.",
        ],
        'nl' => [
            'Hoe meet u een raam op voor een plisségordijn, hoe monteert u het en hoe haalt u het weer weg? Hier vindt u de gidsen voor opmeten, monteren en demonteren.' => 'Hoe meet u een raam op voor een plisségordijn? Hoe monteert u het en haalt u het weer weg? Hier de gidsen voor opmeten, monteren en demonteren.',
            'Driehoekig plisségordijnsysteem: op maat gesneden voor driehoekig glas, zoals puntgevels en zolderramen. Werking, sterke en zwakke punten op deze pagina.' => 'Driehoekig plisségordijnsysteem: op maat gesneden voor driehoekig glas, zoals puntgevels en zolderramen. Werking, sterke en zwakke punten op een rij.',
            'Gratis adviesgesprek aan huis: adviesgesprek in onze servicegebieden: het team bekijkt uw ramen ter plaatse en adviseert over maat, montage, model en stof.' => 'Gratis adviesgesprek aan huis in de servicegebieden. Het team bekijkt uw ramen ter plaatse en adviseert over maat, montage, model en stofkeuze.',
            'Hoe verwijder je een plisségordijn? Stappen voor systemen met schroeven, tape en haken zonder schade, plus veelgemaakte fouten en tips voor terughangen.' => 'Hoe verwijder je een plisségordijn? Stappen voor schroef-, tape- en haaksystemen zonder schade, plus veelgemaakte fouten en tips voor terughangen.',
            'Hoe werkt het plissé-mechanisme? Taak van koord, profielen en vergrendeling; openen van onderaf en bovenaf, het verschil tussen koordloos en gemotoriseerd.' => 'Hoe werkt het plissé-mechanisme? De taak van koord, profielen en vergrendeling, openen van onder en boven, en koordloos tegenover gemotoriseerd.',
            'Horizontaal plisségordijnsysteem: de stof vouwt verticaal en opent het raam van onderen of van boven. Werking, geschikte ramen en grenzen op deze pagina.' => 'Horizontaal plisségordijnsysteem: de stof vouwt verticaal en opent het raam van onderen of van boven. Werking, geschikte ramen en grenzen op een rij.',
            'Plisségordijnsysteem met frame: de stof zit in een aluminium frame en beweegt mee met de raamvleugel. Werking, geschikte ruimtes en grenzen op deze pagina.' => 'Plisségordijnsysteem met frame: de stof zit in een aluminium frame en beweegt mee met de raamvleugel. Werking, geschikte ruimtes en grenzen.',
            'Montage- en Toepassingsvoorwaarden: eisen aan het opmeten, montagesoorten, ondergrond, afspraken, schademelding en controle na de montage van uw gordijn.' => 'Montage- en Toepassingsvoorwaarden: eisen aan opmeten, montagesoort en ondergrond. Verder afspraken, schademelding en de controle na montage.',
            'Inmeten of afspraak aanvragen: vraag een meetafspraak aan bij u thuis of op uw werk; ons team meet uw ramen ter plekke op zodat u met vertrouwen bestelt.' => 'Inmeten of afspraak aanvragen: vraag een meetafspraak aan bij u thuis of op het werk. Het team meet uw ramen ter plekke op zodat u zeker bestelt.',
            'Toepassingsgebieden voor plisségordijnen: woonkamer, slaapkamer, kantoor, hotel, caravan en bijzondere ramen. Vind uw ruimte naar licht, privacy en vocht.' => 'Toepassingsgebieden voor plisségordijnen: woonkamer, slaapkamer, kantoor, hotel, caravan en bijzondere ramen. Kies naar licht, privacy en vocht.',
            'Plisségordijn met beugels: montage op muur, plafond en vast glas, keuze van de plug per muursoort, stappen, veelgemaakte fouten en sporen na demontage.' => 'Plisségordijn met beugels: montage op muur, plafond en vast glas, pluggen per muursoort. Ook stappen, veelgemaakte fouten en sporen na demontage.',
            'Plisségordijn met portrait: werking van portrayhouders en profiel, montagestappen, veelgemaakte fouten, demontage en de wisselende betekenis van de term.' => 'Plisségordijn met portrait: werking van houders en profiel, montagestappen en typische fouten. Ook demontage en de wisselende betekenis van de term.',
            'Plisségordijn met schroeven: schroeven in pvc-, aluminium en houten kozijnen, montagevolgorde, veelgemaakte fouten, oplossingen en sporen na demontage.' => 'Plisségordijn met schroeven: schroeven in pvc-, aluminium en houten kozijnen in de juiste volgorde. Ook veelgemaakte fouten en sporen na demontage.',
            'Toestemming voor commerciële elektronische berichten: toestemming voor campagne- en aanbiedingsberichten: kanaal, registratie, weigering en het IYS-proces.' => 'Toestemming voor commerciële elektronische berichten: campagnes en aanbiedingen per kanaal. Uitleg over registratie, weigering en het IYS-proces.',
        ],
    ];

    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $locale => $descriptions) {
            foreach ($descriptions as $before => $after) {
                DB::table('seo_metadata')
                    ->where('locale', $locale)
                    ->where('meta_description', $before)
                    ->update(['meta_description' => $after, 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // The previous descriptions were cut in search results; nothing is restored.
    }
};
