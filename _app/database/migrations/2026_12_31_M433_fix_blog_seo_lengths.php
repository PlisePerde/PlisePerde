<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Brings the search titles and descriptions of the blog posts (eleven posts, every language) and of the blog index to the house
 * rules: a title of 30 to 55 characters and a description of 140 to 155, both opening with the page name. A row is rewritten only
 * while its text breaks a rule, so a text an editor has already corrected is never overwritten.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    /** @var array<string, array{0: string, 1: string}> "locale|slug" => [title, description] */
    private const array POSTS = [
        'de|wie-funktioniert-der-plissee-mechanismus' => ['Wie funktioniert der Plissee-Mechanismus?', 'Wie funktioniert der Plissee-Mechanismus? Schnursystem, Faltenstruktur, Öffnen und Schließen sowie Details zum Motorantrieb Schritt für Schritt erklärt.'],
        'en|how-does-the-pleated-blind-mechanism-work' => ['How Does the Pleated Blind Mechanism Work?', 'How Does the Pleated Blind Mechanism Work? Cord system, pleat structure, open-close principle and motorised mechanism details, explained step by step.'],
        'fr|comment-fonctionne-le-mecanisme-du-store-plisse' => ['Comment fonctionne le mécanisme du store plissé ?', 'Comment fonctionne le mécanisme du store plissé ? Système de cordon, plis, principe d\'ouverture-fermeture et détails du mécanisme motorisé expliqués.'],
        'nl|hoe-werkt-het-plisse-mechanisme' => ['Hoe werkt het plissé-mechanisme?', 'Hoe werkt het plissé-mechanisme? Koordsysteem, vouwstructuur, open-dichtprincipe en details van het gemotoriseerde mechanisme, stap voor stap uitgelegd.'],
        'tr|plise-perde-mekanizmasi-nasil-calisir' => ['Plise Perde Mekanizması Nasıl Çalışır?', 'Plise Perde Mekanizması Nasıl Çalışır? Kordon sistemi, kıvrım yapısı, açma-kapama prensibi ve motorlu mekanizma detaylarını adım adım öğrenin.'],
        'de|wie-wechselt-man-die-plissee-kordel' => ['Wie wechselt man die Plissee-Kordel?', 'Wie wechselt man die Plissee-Kordel? Schritt-für-Schritt-Anleitung zum Ersetzen einer gerissenen Schnur: Schnurwahl, Werkzeuge und Profitipps.'],
        'en|how-to-replace-a-pleated-blind-cord' => ['How to Replace a Pleated Blind Cord?', 'How to Replace a Pleated Blind Cord? Step-by-step guide to replacing a broken or worn cord: choosing the right cord, necessary tools and professional tips.'],
        'fr|comment-remplacer-le-cordon-d-un-store-plisse' => ['Comment remplacer le cordon d\'un store plissé ?', 'Comment remplacer le cordon d\'un store plissé ? Guide pas à pas pour remplacer un cordon cassé ou usé : bon cordon, outils nécessaires et astuces.'],
        'nl|hoe-vervang-je-de-plisse-koord' => ['Hoe vervang je de plissé-koord?', 'Hoe vervang je de plissé-koord? Stap-voor-stap handleiding voor het vervangen van een gebroken of versleten koord: koordkeuze, gereedschap en vaktips.'],
        'tr|plise-perde-ipi-nasil-degistirilir' => ['Plise Perde İpi Nasıl Değiştirilir?', 'Plise Perde İpi Nasıl Değiştirilir? Kopan veya yıpranan kordonu adım adım değiştirme rehberi: doğru ip seçimi, gerekli aletler ve profesyonel teknikler.'],
        'de|wie-repariert-man-ein-plissee' => ['Wie repariert man ein Plissee?', 'Wie repariert man ein Plissee? Schnur, Leiste und Gewebe Schritt für Schritt reparieren. Was Sie selbst beheben und was ein Fachmann lösen sollte.'],
        'en|how-to-repair-a-pleated-blind' => ['How to Repair a Pleated Blind?', 'How to Repair a Pleated Blind? Cord repair, rail repair and fabric replacement step by step. Which faults can you fix yourself and which need a pro?'],
        'fr|comment-reparer-un-store-plisse' => ['Comment réparer un store plissé ?', 'Comment réparer un store plissé ? Réparer le cordon, le rail et changer le tissu pas à pas. Quelles pannes réparer soi-même, lesquelles confier à un pro ?'],
        'nl|hoe-repareer-je-een-plissegordijn' => ['Hoe repareer je een plisségordijn?', 'Hoe repareer je een plisségordijn? Koord, rail en stof stap voor stap repareren. Welke storingen zelf te verhelpen zijn en welke een vakman vereisen.'],
        'tr|plise-perde-tamiri-nasil-yapilir' => ['Plise Perde Tamiri Nasıl Yapılır?', 'Plise Perde Tamiri Nasıl Yapılır? İp tamiri, ray tamiri ve kumaş değişimi adım adım. Hangi arızayı kendin giderirsin, hangisi için uzman gerekir?'],
        'de|wie-waehlt-man-plissee-stoff' => ['Wie wählt man Plissee-Stoff? Tipps zur Auswahl', 'Wie wählt man Plissee-Stoff? Transparent, Sonnenschutz, Halbdunkel und Blackout: Lichtdurchlässigkeit, Farbe und ein raumbezogener Auswahlratgeber.'],
        'en|how-to-choose-pleated-blind-fabric' => ['How to Choose Pleated Blind Fabric?', 'How to Choose Pleated Blind Fabric? Sheer, solar, dimout and blackout types, light transmission, colour and a room-based guide to choosing well.'],
        'fr|comment-choisir-le-tissu-du-store-plisse' => ['Comment choisir le tissu du store plissé ?', 'Comment choisir le tissu du store plissé ? Voile, pare-soleil, semi-occultant et blackout : lumière transmise, couleur et conseils de choix par pièce.'],
        'nl|hoe-kies-je-plisse-stof' => ['Hoe kies je plissé-stof? Soorten en tips', 'Hoe kies je plissé-stof? Transparant, zonwerend, halverduisterend en blackout: lichtdoorlatendheid, kleur en een gids per kamer voor de juiste keuze.'],
        'tr|plise-perde-kumasi-nasil-secilir' => ['Plise Perde Kumaşı Nasıl Seçilir?', 'Plise Perde Kumaşı Nasıl Seçilir? Tül, güneşlik, yarı karartma ve blackout türleri, ışık geçirgenliği, renk ve odaya göre seçim rehberini inceleyin.'],
        'de|welche-materialien-hat-ein-plissee' => ['Welche Materialien hat ein Plissee?', 'Welche Materialien hat ein Plissee? Gewebe, Aluminiumprofil, Schnur, Zubehör und Montageelemente im Detail, inklusive technischer Daten und Hinweise.'],
        'en|what-are-pleated-blind-materials' => ['What Are Pleated Blind Materials?', 'What Are Pleated Blind Materials? Fabric, aluminium profile, cord, accessories and mounting elements in detail, with technical specifications.'],
        'fr|quels-sont-les-materiaux-du-store-plisse' => ['Quels sont les matériaux du store plissé ?', 'Quels sont les matériaux du store plissé ? Tissu, profil aluminium, cordon, accessoires et éléments de fixation en détail, avec spécifications techniques.'],
        'nl|welke-materialen-heeft-een-plissegordijn' => ['Welke materialen heeft een plisségordijn?', 'Welke materialen heeft een plisségordijn? Stof, aluminiumprofiel, koord, accessoires en montage-elementen in detail, met technische specificaties.'],
        'tr|plise-perde-malzemeleri-nelerdir' => ['Plise Perde Malzemeleri Nelerdir?', 'Plise Perde Malzemeleri Nelerdir? Kumaş, alüminyum profil, kordon, aksesuar ve montaj elemanlarını teknik özellikleriyle birlikte detaylı inceleyin.'],
        'de|wie-reinigt-man-ein-plissee' => ['Wie reinigt man ein Plissee? Pflege und Waschen', 'Wie reinigt man ein Plissee? Waschmethoden je nach Gewebeart, von der täglichen Pflege bis zur Tiefenreinigung, und typische Fehler im Überblick.'],
        'en|how-to-clean-a-pleated-blind' => ['How to Clean a Pleated Blind? Easy Care Guide', 'How to Clean a Pleated Blind? Washing methods by fabric type, from daily care to deep cleaning, plus the most common mistakes to avoid in use.'],
        'fr|comment-nettoyer-un-store-plisse' => ['Comment nettoyer un store plissé ?', 'Comment nettoyer un store plissé ? Méthodes de lavage par type de tissu, de l\'entretien quotidien au nettoyage en profondeur, et erreurs courantes.'],
        'nl|hoe-reinig-je-een-plissegordijn' => ['Hoe reinig je een plisségordijn?', 'Hoe reinig je een plisségordijn? Wasmethoden per stofsoort, van dagelijks onderhoud tot dieptereiniging, en veelgemaakte fouten die u kunt vermijden.'],
        'tr|plise-perde-temizligi-nasil-yapilir' => ['Plise Perde Temizliği Nasıl Yapılır?', 'Plise Perde Temizliği Nasıl Yapılır? Günlük bakımdan derin temizliğe, kumaş türüne göre yıkama yöntemleri ve sık yapılan hataları bu rehberde bulun.'],
        'de|wie-man-ein-plissee-ausbaut' => ['Wie man ein Plissee ausbaut? Sicher entfernen', 'Wie man ein Plissee ausbaut? Sichere Demontageschritte zum Reinigen, Austauschen oder Umziehen bei Schraub- und Klebesystemen, Schritt für Schritt.'],
        'en|how-to-remove-a-pleated-blind' => ['How to Remove a Pleated Blind?', 'How to Remove a Pleated Blind? Safe removal steps for cleaning, replacement or moving, for both screwed and adhesive mounting systems, step by step.'],
        'fr|comment-retirer-un-store-plisse' => ['Comment retirer un store plissé ?', 'Comment retirer un store plissé ? Étapes de démontage sécurisées pour nettoyer, remplacer ou déménager avec les systèmes vissé et autocollant.'],
        'nl|hoe-verwijder-je-een-plissegordijn' => ['Hoe verwijder je een plisségordijn?', 'Hoe verwijder je een plisségordijn? Veilige demontagestappen voor reinigen, vervangen of verhuizen, bij zowel schroef- als zelfklevende systemen.'],
        'tr|plise-perde-nasil-cikarilir' => ['Plise Perde Nasıl Çıkarılır? Güvenli Sökme', 'Plise Perde Nasıl Çıkarılır? Vidalı ve yapışkanlı sistemlerde temizlik, değişim veya taşınma için güvenli sökme adımlarını ayrıntılı öğrenin.'],
        'de|wie-man-ein-plissee-montiert' => ['Wie man ein Plissee montiert? Schritt für Schritt', 'Wie man ein Plissee montiert? Montage bei Schraub- und Klebesystemen: Welche Werkzeuge nötig sind und worauf Profis bei der Montage achten, erklärt.'],
        'en|how-to-install-a-pleated-blind' => ['How to Install a Pleated Blind?', 'How to Install a Pleated Blind? Step-by-step installation for screwed and adhesive systems: which tools you need and what professionals watch out for.'],
        'fr|comment-poser-un-store-plisse' => ['Comment poser un store plissé ?', 'Comment poser un store plissé ? Pose pas à pas pour systèmes vissé et autocollant : quels outils sont nécessaires et les conseils des professionnels.'],
        'nl|hoe-monteer-je-een-plissegordijn' => ['Hoe monteer je een plisségordijn?', 'Hoe monteer je een plisségordijn? Montage stap voor stap bij schroef- en zelfklevende systemen: gereedschappen, werkwijze en tips van professionals.'],
        'tr|plise-perde-montaji-nasil-yapilir' => ['Plise Perde Montajı Nasıl Yapılır?', 'Plise Perde Montajı Nasıl Yapılır? Vidalı ve yapışkanlı sistemlerde hangi araçlar gerekir, perde nasıl takılır ve profesyoneller nelere dikkat eder?'],
        'de|wie-misst-man-ein-plissee' => ['Wie misst man ein Plissee? Anleitung zum Messen', 'Wie misst man ein Plissee? Für Isolierglas und Glasleisten: Welche Werkzeuge Sie brauchen, worauf Sie achten müssen. Der professionelle Messratgeber.'],
        'en|how-to-measure-for-a-pleated-blind' => ['How to Measure for a Pleated Blind?', 'How to Measure for a Pleated Blind? Measuring for between-glass and bead-mounted blinds: tools you need and what to watch out for. A professional guide.'],
        'fr|comment-mesurer-pour-un-store-plisse' => ['Comment mesurer pour un store plissé ?', 'Comment mesurer pour un store plissé ? Mesurer pour vitrage isolant et parcloses : quels outils et quels points de vigilance. Guide de mesure pro.'],
        'nl|hoe-meet-je-voor-een-plissegordijn' => ['Hoe meet je voor een plisségordijn?', 'Hoe meet je voor een plisségordijn? Meten voor isolatieglas en glaslatten: welke gereedschappen u nodig heeft en waar op te letten. Professionele gids.'],
        'tr|plise-perde-olcusu-nasil-alinir' => ['Plise Perde Ölçüsü Nasıl Alınır?', 'Plise Perde Ölçüsü Nasıl Alınır? Cam içi ve cam çıtası üstü ölçü alma adımları, gerekli araçlar ve dikkat edilecek noktalar profesyonel rehberde.'],
        'de|wie-wird-ein-plissee-hergestellt' => ['Wie wird ein Plissee hergestellt?', 'Wie wird ein Plissee hergestellt? Fertigung Schritt für Schritt: Gewebeanpassung, Falten, Profilzuschnitt, Schnurmontage und Qualitätskontrolle.'],
        'en|how-is-a-pleated-blind-made' => ['How Is a Pleated Blind Made? Production Steps', 'How Is a Pleated Blind Made? Manufacturing step by step: fabric preparation, pleating, profile cutting, cord mounting and quality control checks.'],
        'fr|comment-est-fabrique-un-store-plisse' => ['Comment est fabriqué un store plissé ?', 'Comment est fabriqué un store plissé ? Fabrication pas à pas : préparation du tissu, pliage, découpe du profil, pose du cordon et contrôle qualité.'],
        'nl|hoe-wordt-een-plissegordijn-gemaakt' => ['Hoe wordt een plisségordijn gemaakt?', 'Hoe wordt een plisségordijn gemaakt? Productieproces stap voor stap: stofvoorbereiding, vouwen, profielsnede, koordmontage en kwaliteitscontrole in detail.'],
        'tr|plise-perde-nasil-yapilir' => ['Plise Perde Nasıl Yapılır? Üretim Adımları', 'Plise Perde Nasıl Yapılır? Üretim sürecini adım adım öğrenin: kumaş hazırlama, kıvrımlama, profil kesimi, kordon montajı ve kalite kontrolü.'],
        'de|was-ist-ein-plissee' => ['Was ist ein Plissee? Aufbau, Technik, Vorteile', 'Was ist ein Plissee? Wie es funktioniert und aus welchen Materialien es besteht: umfassender Ratgeber mit Technik, Geschichte und Vorteilen.'],
        'en|what-is-a-pleated-blind' => ['What Is a Pleated Blind? Types and Benefits', 'What Is a Pleated Blind? How it works and what it is made of: a comprehensive guide with its technology, history and advantages for buyers all in one.'],
        'fr|qu-est-ce-qu-un-store-plisse' => ['Qu\'est-ce qu\'un store plissé ?', 'Qu\'est-ce qu\'un store plissé ? Comment il fonctionne et de quels matériaux il est fait ? Guide complet sur sa technologie, son histoire et ses avantages.'],
        'nl|wat-is-een-plissegordijn' => ['Wat is een plisségordijn? Werking en voordelen', 'Wat is een plisségordijn? Hoe het werkt en uit welke materialen het is gemaakt? Uitgebreide gids met technologie, geschiedenis en voordelen.'],
        'tr|plise-perde-nedir' => ['Plise Perde Nedir? Tanım, Çalışma ve Avantajlar', 'Plise Perde Nedir? Nasıl çalıştığını, hangi malzemelerden üretildiğini, tarihçesini ve avantajlarını anlatan kapsamlı ve güncel bir rehberdir.'],
    ];

    /** @var array<string, array{0: string, 1: string}> locale => [title, description] */
    private const array INDEX = [
        'tr' => ['Blog: Plise Perde Rehberleri ve Püf Noktaları', 'Blog: plise perde seçimi, ölçü alma, montaj, tamir ve temizlik üzerine uzman rehberleri; kumaş, mekanizma ve bakım ipuçlarını kolayca bulun.'],
        'en' => ['Blog: Pleated Blind Guides and Practical Tips', 'Blog: expert guides on choosing, measuring, installing, repairing and cleaning pleated blinds, with fabric, mechanism and care tips for every home.'],
        'de' => ['Blog: Plissee-Ratgeber und praktische Tipps', 'Blog: Ratgeber zu Auswahl, Aufmaß, Montage, Reparatur und Reinigung von Plissees mit praktischen Tipps zu Gewebe, Mechanik und Pflege für jedes Zuhause.'],
        'fr' => ['Blog : guides et conseils sur les stores plissés', 'Blog : guides d’experts pour choisir, mesurer, poser, réparer et nettoyer vos stores plissés, avec des conseils sur les tissus et les mécanismes.'],
        'nl' => ['Blog: plisségordijn gidsen en praktische tips', 'Blog: deskundige gidsen over kiezen, meten, monteren, repareren en reinigen van plisségordijnen, met praktische tips over stof en mechanisme.'],
    ];

    public function up(): void
    {
        foreach (self::POSTS as $key => [$title, $description]) {
            [$locale, $slug] = explode('|', $key, 2);
            $postId = DB::table('slugs')->where('locale', $locale)->where('slug', $slug)->value('post_id');

            if ($postId === null) {
                continue;
            }

            $name = (string) DB::table('post_translations')->where('post_id', $postId)->where('locale', $locale)->value('title');
            $row = DB::table('seo_metadata')->where('post_id', $postId)->where('locale', $locale);
            $current = (clone $row)->first(['meta_title', 'meta_description']);

            if ($current !== null) {
                $this->rewrite($row, $current, $name, $title, $description);
            }
        }

        foreach (self::INDEX as $locale => [$title, $description]) {
            $row = DB::table('seo_metadata')->where('route_key', 'blog_index')->where('locale', $locale);
            $current = (clone $row)->first(['meta_title', 'meta_description']);

            if ($current === null) {
                if (! DB::table('locales')->where('code', $locale)->exists()) {
                    continue;
                }

                DB::table('seo_metadata')->insert(['route_key' => 'blog_index', 'locale' => $locale, 'meta_title' => $title, 'meta_description' => $description]);

                continue;
            }

            $this->rewrite($row, $current, 'Blog', $title, $description);
        }
    }

    public function down(): void
    {
        // The previous texts broke the rules; nothing is restored.
    }

    private function rewrite(Builder $row, stdClass $current, string $name, string $title, string $description): void
    {
        $changes = [];

        if (! $this->fits((string) $current->meta_title, $name, 30, 55)) {
            $changes['meta_title'] = $title;
        }

        if (! $this->fits((string) $current->meta_description, $name, 140, 155)) {
            $changes['meta_description'] = $description;
        }

        if ($changes !== []) {
            $row->update($changes);
        }
    }

    private function fits(string $text, string $name, int $min, int $max): bool
    {
        $length = mb_strlen($text);

        return $length >= $min && $length <= $max && str_starts_with($text, $name) && ($text === $name || in_array(mb_substr($text, mb_strlen($name), 1), self::SEPARATORS, true));
    }
};
