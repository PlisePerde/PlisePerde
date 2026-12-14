<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\Page;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;

/**
 * Adds the sections of the second comparisons hub design (spec 079 v2) to the blocks of the hub in one language: a choose-by-priority
 * list of links, a caption and clear price words on the summary matrix, a list of cases where the other system wins, and a closing
 * step. The result is the same ordinary content blocks an editor writes in the panel; nothing is added when the hub already has them,
 * so the change can be applied again and never overwrites an editor's work. The links are built from the addresses in force.
 */
final readonly class ComparisonHubSections
{
    /** The comparison pages in the order of the seed files; the keys the texts below refer to. */
    private const array ITEMS = ['zebra', 'roller', 'venetian', 'sheer', 'honeycomb', 'duette', 'curtain', 'panel', 'screen', 'zip', 'blackout', 'vertical'];

    /** The price direction of each matrix row, in the order of ITEMS: 0 pleated is cheaper, 1 similar, 2 pleated costs more. */
    private const array PRICE_DIRECTION = [0, 2, 1, 2, 0, 0, 0, 1, 1, 0, 1, 2];

    /** The comparisons each priority line points to. */
    private const array PRIORITY_ITEMS = [['blackout', 'zebra', 'roller'], ['honeycomb', 'duette'], ['roller', 'vertical'], ['zebra', 'roller'], ['roller', 'venetian'], ['zip', 'screen'], ['sheer', 'curtain'], ['panel', 'vertical']];

    /** The comparisons each case where the other system wins points to. */
    private const array CASE_ITEMS = [['roller'], ['honeycomb'], ['zip', 'screen'], ['vertical', 'panel']];

    /**
     * @var array<string, array{priority_heading: string, priorities: list<string>, caption: string, prices: list<string>, cases_heading: string, cases_intro: string, cases: list<array{0: string, 1: string}>, next_heading: string, next: string}>
     */
    private const array TEXTS = [
        'tr' => [
            'priority_heading' => 'Önceliğinize Göre Seçin',
            'priorities' => ['Tam karanlık istiyorsanız', 'Isı yalıtımı öncelikliyse', 'Bütçe belirleyiciyse', 'Pencereniz dar, eğimli veya şekilliyse', 'Kiralık evdeyseniz (delmeden montaj)', 'Dış mekân veya güneş alan cepheyse', 'Dekoratif bir katman istiyorsanız', 'Geniş cam veya sürgülü kapıysa'],
            'caption' => 'Plise perde ile 12 perde sisteminin yan yana karşılaştırması',
            'prices' => ['Plise daha ekonomik', 'Benzer fiyat aralığı', 'Plise daha pahalı'],
            'cases_heading' => 'Ne Zaman Plise Seçmemelisiniz?',
            'cases_intro' => 'Plise her durumda en iyi seçim değildir. Aşağıdaki durumlarda rakip sistem daha doğru olabilir; ilgili karşılaştırma sayfaları bunu açıkça yazar.',
            'cases' => [['Yalnızca en düşük fiyat önemliyse', 'standart ölçülü pencerede stor perde daha ucuzdur.'], ['En yüksek ısı yalıtımını istiyorsanız', 'hücreli honeycomb yapısı plisenin önüne geçer.'], ['Veranda ya da dış cepheyse', 'rüzgâra dayanıklı zip veya screen perde gerekir.'], ['Çok geniş camlarda', 'dikey veya japon perde daha ekonomik ve pratiktir.']],
            'next_heading' => 'Sonraki Adım',
            'next' => 'Karşılaştırmayı bitirdiyseniz <a href="{catalog}">katalogdaki plise perdelere</a> bakabilir, <a href="{samples}">kumaş numunesi isteyebilir</a> ya da <a href="{appointment}">ölçüm randevusu alabilirsiniz</a>.',
        ],
        'en' => [
            'priority_heading' => 'Choose by Your Priority',
            'priorities' => ['If you want full darkness', 'If heat insulation comes first', 'If budget decides', 'If your window is narrow, slanted or shaped', 'If you rent (no drilling)', 'For outdoor spaces or sun-facing facades', 'If you want a decorative layer', 'For wide glass or sliding doors'],
            'caption' => 'Pleated blinds compared side by side with 12 other systems',
            'prices' => ['Pleated is cheaper', 'Similar price range', 'Pleated costs more'],
            'cases_heading' => 'When Not to Choose Pleated Blinds',
            'cases_intro' => 'Pleated blinds are not the best choice in every case. In the situations below another system may suit you better; each comparison page says so plainly.',
            'cases' => [['If the lowest price is all that matters', 'a roller blind costs less on a standard-size window.'], ['If you want the highest heat insulation', 'the cellular honeycomb build beats a plain pleat.'], ['On a veranda or an outer facade', 'you need a wind-resistant zip or screen blind.'], ['On very wide glass', 'a vertical or panel blind is cheaper and more practical.']],
            'next_heading' => 'Next Step',
            'next' => 'Once you have compared, you can browse the pleated blinds in the <a href="{catalog}">catalogue</a>, order <a href="{samples}">fabric samples</a> or book a <a href="{appointment}">measurement appointment</a>.',
        ],
        'de' => [
            'priority_heading' => 'Nach Ihrer Priorität wählen',
            'priorities' => ['Wenn Sie völlige Dunkelheit wollen', 'Wenn Wärmedämmung Vorrang hat', 'Wenn das Budget entscheidet', 'Bei schmalen, schrägen oder geformten Fenstern', 'Wenn Sie zur Miete wohnen (ohne Bohren)', 'Für draußen oder sonnige Fassaden', 'Wenn Sie eine dekorative Ebene möchten', 'Bei breiten Glasflächen oder Schiebetüren'],
            'caption' => 'Plissee im direkten Vergleich mit 12 anderen Systemen',
            'prices' => ['Plissee ist günstiger', 'Ähnliche Preisklasse', 'Plissee kostet mehr'],
            'cases_heading' => 'Wann Sie kein Plissee wählen sollten',
            'cases_intro' => 'Ein Plissee ist nicht in jedem Fall die beste Wahl. In den folgenden Fällen passt ein anderes System womöglich besser; die jeweilige Vergleichsseite sagt das offen.',
            'cases' => [['Wenn nur der niedrigste Preis zählt', 'ist ein Rollo bei Standardmaß günstiger.'], ['Wenn Sie die beste Wärmedämmung wollen', 'liegt die Wabenstruktur vor dem einfachen Plissee.'], ['Auf der Veranda oder an der Außenfassade', 'brauchen Sie ein windfestes Zip- oder Screen-System.'], ['Bei sehr breiten Glasflächen', 'sind Vertikal- oder Panelsysteme günstiger und praktischer.']],
            'next_heading' => 'Nächster Schritt',
            'next' => 'Haben Sie verglichen, können Sie im <a href="{catalog}">Katalog</a> stöbern, <a href="{samples}">Stoffmuster</a> anfordern oder einen <a href="{appointment}">Aufmaßtermin</a> buchen.',
        ],
        'fr' => [
            'priority_heading' => 'Choisir selon votre priorité',
            'priorities' => ['Si vous voulez l’obscurité totale', 'Si l’isolation thermique prime', 'Si le budget décide', 'Pour une fenêtre étroite, inclinée ou de forme spéciale', 'Si vous êtes locataire (sans perçage)', 'Pour l’extérieur ou une façade ensoleillée', 'Si vous voulez une couche décorative', 'Pour une grande baie ou une porte coulissante'],
            'caption' => 'Le store plissé comparé côte à côte à 12 autres systèmes',
            'prices' => ['Le plissé est moins cher', 'Fourchette de prix similaire', 'Le plissé coûte plus cher'],
            'cases_heading' => 'Quand ne pas choisir un store plissé',
            'cases_intro' => 'Le store plissé n’est pas le meilleur choix dans tous les cas. Dans les situations ci-dessous, un autre système peut mieux convenir ; chaque page de comparatif le dit clairement.',
            'cases' => [['Si seul le prix le plus bas compte', 'un store enrouleur coûte moins cher sur une fenêtre standard.'], ['Si vous voulez la meilleure isolation thermique', 'la structure en nid d’abeille l’emporte sur le plissé simple.'], ['Sur une véranda ou une façade extérieure', 'il faut un store zip ou screen résistant au vent.'], ['Sur de très grandes surfaces vitrées', 'un store vertical ou à panneaux est moins cher et plus pratique.']],
            'next_heading' => 'Étape suivante',
            'next' => 'Une fois la comparaison faite, vous pouvez parcourir le <a href="{catalog}">catalogue</a>, demander des <a href="{samples}">échantillons de tissu</a> ou prendre un <a href="{appointment}">rendez-vous de mesure</a>.',
        ],
        'nl' => [
            'priority_heading' => 'Kies op uw prioriteit',
            'priorities' => ['Als u volledige duisternis wilt', 'Als warmte-isolatie voorgaat', 'Als het budget beslist', 'Bij een smal, schuin of speciaal gevormd raam', 'Als u huurt (zonder boren)', 'Voor buiten of zonnige gevels', 'Als u een decoratieve laag wilt', 'Bij brede glaspartijen of schuifdeuren'],
            'caption' => 'Plissé naast 12 andere systemen vergeleken',
            'prices' => ['Plissé is goedkoper', 'Vergelijkbaar prijsniveau', 'Plissé kost meer'],
            'cases_heading' => 'Wanneer u geen plissé moet kiezen',
            'cases_intro' => 'Plissé is niet in elk geval de beste keuze. In de onderstaande situaties past een ander systeem mogelijk beter; elke vergelijkingspagina zegt dat openlijk.',
            'cases' => [['Als alleen de laagste prijs telt', 'is een rolgordijn bij standaardmaat goedkoper.'], ['Als u de beste warmte-isolatie wilt', 'wint de honingraatstructuur van gewoon plissé.'], ['Op een veranda of buitengevel', 'hebt u een windbestendig zip- of screensysteem nodig.'], ['Bij zeer brede glaspartijen', 'zijn verticale of paneelsystemen goedkoper en praktischer.']],
            'next_heading' => 'Volgende stap',
            'next' => 'Na het vergelijken kunt u de <a href="{catalog}">catalogus</a> bekijken, <a href="{samples}">stofstalen</a> aanvragen of een <a href="{appointment}">opmeetafspraak</a> boeken.',
        ],
    ];

    public function __construct(private ContentUrl $urls, private StorePages $pages) {}

    /**
     * @param  list<array<string, mixed>>  $blocks  the stored blocks of the hub in this language
     * @return list<array<string, mixed>>|null the blocks with the new sections, or null when nothing is to change
     */
    public function apply(array $blocks, string $locale): ?array
    {
        $texts = self::TEXTS[$locale] ?? null;
        $links = $this->links($locale);
        $headings = array_keys(array_filter($blocks, static fn (array $block): bool => ($block['type'] ?? null) === 'heading'));

        if ($texts === null || $links === [] || count($headings) < 2 || $this->has($blocks, $texts['priority_heading'])) {
            return null;
        }

        $matrix = $headings[0];
        $faq = $headings[array_key_last($headings)];
        $middle = array_map(fn (array $block): array => $this->matrix($block, $texts), array_slice($blocks, $matrix, $faq - $matrix));

        return [
            ...array_slice($blocks, 0, $matrix),
            ...$this->priorities($texts, $links),
            ...$middle,
            ...$this->cases($texts, $links),
            ...array_slice($blocks, $faq),
            ...$this->next($texts, $locale),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function has(array $blocks, string $heading): bool
    {
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'heading' && ($block['text'] ?? null) === $heading) {
                return true;
            }
        }

        return false;
    }

    /**
     * The path and the title of each comparison page in this language, by item key.
     *
     * @return array<string, array{path: string, title: string}>
     */
    private function links(string $locale): array
    {
        $links = [];

        foreach (self::ITEMS as $key) {
            $file = json_decode((string) file_get_contents(database_path('seeders/data/comparison-pages/'.$key.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $row = $file['locales'][$locale] ?? null;
            if ($row !== null && Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->exists()) {
                $links[$key] = ['path' => $this->urls->path($row['slug'], $locale), 'title' => $row['title']];
            }
        }

        return $links;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array{caption: string, prices: list<string>}  $texts
     * @return array<string, mixed>
     */
    private function matrix(array $block, array $texts): array
    {
        if (($block['type'] ?? null) !== 'table') {
            return $block;
        }

        $block['caption'] ??= $texts['caption'];
        $rows = array_values((array) $block['rows']);

        if (count((array) $block['columns']) === 5 && count($rows) === count(self::PRICE_DIRECTION)) {
            foreach ($rows as $index => $row) {
                $rows[$index][3] = $texts['prices'][self::PRICE_DIRECTION[$index]];
            }

            $block['rows'] = $rows;
        }

        return $block;
    }

    /**
     * @param  array{priority_heading: string, priorities: list<string>}  $texts
     * @param  array<string, array{path: string, title: string}>  $links
     * @return list<array<string, mixed>>
     */
    private function priorities(array $texts, array $links): array
    {
        $blocks = [['type' => 'heading', 'level' => 2, 'text' => $texts['priority_heading']]];

        foreach (self::PRIORITY_ITEMS as $index => $keys) {
            $blocks[] = ['type' => 'paragraph', 'text' => '<p><strong>'.e($texts['priorities'][$index]).':</strong> '.$this->anchors($keys, $links).'</p>'];
        }

        return $blocks;
    }

    /**
     * @param  array{cases_heading: string, cases_intro: string, cases: list<array{0: string, 1: string}>}  $texts
     * @param  array<string, array{path: string, title: string}>  $links
     * @return list<array<string, mixed>>
     */
    private function cases(array $texts, array $links): array
    {
        $blocks = [['type' => 'heading', 'level' => 2, 'text' => $texts['cases_heading']], ['type' => 'paragraph', 'text' => '<p>'.e($texts['cases_intro']).'</p>']];

        foreach (self::CASE_ITEMS as $index => $keys) {
            [$case, $reason] = $texts['cases'][$index];
            $blocks[] = ['type' => 'paragraph', 'text' => '<p><strong>'.e($case).':</strong> '.e($reason).' ('.$this->anchors($keys, $links).')</p>'];
        }

        return $blocks;
    }

    /**
     * @param  array{next_heading: string, next: string}  $texts
     * @return list<array<string, mixed>>
     */
    private function next(array $texts, string $locale): array
    {
        $catalog = Slug::query()->where('locale', $locale)->whereIn('page_id', Page::query()->where('kind', Page::KIND_CATALOG_HUB)->select('id'))->value('slug');
        $paths = ['{catalog}' => is_string($catalog) ? $this->urls->path($catalog, $locale) : $this->pages->path('samples', $locale), '{samples}' => $this->pages->path('samples', $locale), '{appointment}' => $this->pages->path('appointment.request', $locale)];

        return [['type' => 'heading', 'level' => 2, 'text' => $texts['next_heading']], ['type' => 'paragraph', 'text' => '<p>'.strtr($texts['next'], $paths).'</p>']];
    }

    /**
     * @param  list<string>  $keys
     * @param  array<string, array{path: string, title: string}>  $links
     */
    private function anchors(array $keys, array $links): string
    {
        return implode(', ', array_map(static fn (string $key): string => '<a href="'.e($links[$key]['path']).'">'.e($links[$key]['title']).'</a>', array_filter($keys, static fn (string $key): bool => isset($links[$key]))));
    }
}
