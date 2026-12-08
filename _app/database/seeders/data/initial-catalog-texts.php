<?php

declare(strict_types=1);

/*
 * The first short texts of the initial catalogue; a text the shop already has is never overwritten, and every one is edited on
 * the category and product screens of the panel. `:colour` is the colour word of the product in that language.
 */
return [
    'product_short_description' => [
        'tr' => ':colour renk plise perde, pencerenizin ölçüsüne göre üretilir. En ve boyu girin, fiyatını hemen görün.',
        'en' => ':colour pleated blind, made to the size of your window. Enter the width and height to see the price.',
        'de' => 'Plissee in :colour, nach Maß für Ihr Fenster gefertigt. Breite und Höhe eingeben und den Preis sehen.',
        'fr' => 'Store plissé :colour, fabriqué aux dimensions de votre fenêtre. Saisissez la largeur et la hauteur pour voir le prix.',
        'nl' => ':colour plisségordijn, op maat van uw raam gemaakt. Vul breedte en hoogte in en bekijk de prijs.',
    ],
    'honeycomb_short_description' => [
        'tr' => ':colour renk honeycomb perde, petek yapısıyla ısı yalıtımı sağlar ve pencerenizin ölçüsüne göre üretilir. En ve boyu girin, fiyatını hemen görün.',
        'en' => ':colour honeycomb blind, its cell structure insulates and it is made to the size of your window. Enter the width and height to see the price.',
        'de' => 'Wabenplissee in :colour, die Wabenstruktur dämmt und wird nach Maß für Ihr Fenster gefertigt. Breite und Höhe eingeben und den Preis sehen.',
        'fr' => 'Store nid d\'abeille :colour, sa structure alvéolée isole et il est fabriqué aux dimensions de votre fenêtre. Saisissez la largeur et la hauteur pour voir le prix.',
        'nl' => ':colour honingraatgordijn, de celstructuur isoleert en het wordt op maat van uw raam gemaakt. Vul breedte en hoogte in en bekijk de prijs.',
    ],
    'category_description' => [
        'Düz Plise Perde' => [
            'tr' => 'Sade kumaşlı plise perdeler; renk seçenekleriyle pencerenizin ölçüsüne göre üretilir.',
            'en' => 'Pleated blinds in plain fabric, in a choice of colours and made to the size of your window.',
            'de' => 'Plissees aus einfarbigem Stoff, in mehreren Farben und nach Maß für Ihr Fenster.',
            'fr' => 'Stores plissés en tissu uni, en plusieurs coloris et aux dimensions de votre fenêtre.',
            'nl' => 'Plisségordijnen van effen stof, in meerdere kleuren en op maat van uw raam.',
        ],
        'Blackout Plise Perde' => [
            'tr' => 'Karartma kumaşlı plise perdeler; yatak odaları ve çocuk odaları için ölçünüze göre üretilir.',
            'en' => 'Pleated blinds in blackout fabric, made to measure for bedrooms and children’s rooms.',
            'de' => 'Plissees aus Verdunkelungsstoff, nach Maß für Schlaf- und Kinderzimmer.',
            'fr' => 'Stores plissés en tissu occultant, sur mesure pour les chambres et les chambres d’enfants.',
            'nl' => 'Plisségordijnen van verduisterende stof, op maat voor slaapkamers en kinderkamers.',
        ],
        'Gece Gündüz Plise Perde' => [
            'tr' => 'Işık geçiren ve karartan kumaş bir arada; odanıza giren ışığı gün boyu siz ayarlayın.',
            'en' => 'Light-filtering and darkening fabric in one blind, so you set the light in the room all day.',
            'de' => 'Lichtdurchlässiger und abdunkelnder Stoff in einem Plissee: Sie bestimmen das Licht den ganzen Tag.',
            'fr' => 'Un tissu tamisant et un tissu assombrissant réunis : vous réglez la lumière toute la journée.',
            'nl' => 'Lichtdoorlatende en verduisterende stof in één gordijn: u regelt de hele dag het licht.',
        ],
        'Cam Balkon Plise Perde' => [
            'tr' => 'Cam balkon kanatlarınızın ölçüsüne göre üretilen, cama yakın duran plise perdeler.',
            'en' => 'Pleated blinds made to the size of your balcony glazing panels, sitting close to the glass.',
            'de' => 'Plissees nach Maß für die Flügel Ihres Glasbalkons, nah an der Scheibe.',
            'fr' => 'Stores plissés aux dimensions des vantaux de votre balcon vitré, au plus près de la vitre.',
            'nl' => 'Plisségordijnen op maat van de glaspanelen van uw balkon, dicht tegen het glas.',
        ],
        'Petekli Plise Perde' => [
            'tr' => 'Petek yapılı kumaşıyla pencerenizin ölçüsüne göre üretilen plise perdeler.',
            'en' => 'Pleated blinds with a honeycomb fabric, made to the size of your window.',
            'de' => 'Plissees mit Wabenstoff, nach Maß für Ihr Fenster gefertigt.',
            'fr' => 'Stores plissés à tissu nid d’abeille, fabriqués aux dimensions de votre fenêtre.',
            'nl' => 'Plisségordijnen met honingraatstof, op maat van uw raam gemaakt.',
        ],
        'Düet Plise Perde' => [
            'tr' => 'Düet kumaşlı plise perdeler; düzenli kat görünümüyle ölçünüze göre üretilir.',
            'en' => 'Pleated blinds in duette fabric with even pleats, made to measure.',
            'de' => 'Plissees aus Duo-Stoff mit gleichmäßigen Falten, nach Maß gefertigt.',
            'fr' => 'Stores plissés en tissu duo aux plis réguliers, fabriqués sur mesure.',
            'nl' => 'Plisségordijnen van duostof met gelijkmatige plooien, op maat gemaakt.',
        ],
        'Plise Perde Yedek Parça' => [
            'tr' => 'Plise perdenizi onarmak ve yenilemek için yedek parçalar.',
            'en' => 'Spare parts to repair and refresh your pleated blind.',
            'de' => 'Ersatzteile, um Ihr Plissee zu reparieren und aufzufrischen.',
            'fr' => 'Pièces détachées pour réparer et rafraîchir votre store plissé.',
            'nl' => 'Onderdelen om uw plisségordijn te repareren en op te knappen.',
        ],
    ],
    /* Search engine fields of one category, per language; the visible name of the category stays as it is. */
    'category_seo' => [
        'Petekli Plise Perde' => [
            'tr' => [
                'meta_title' => 'Honeycomb Plise Perde | Ölçüye Özel Honeycomb Perde',
                'meta_description' => 'Honeycomb plise perde: petek yapılı kumaşla üretilen honeycomb perde. En ve boyu siz verin, perdeniz ölçünüze göre hazırlansın.',
                'focus_keyword' => 'honeycomb plise perde',
                'schema_override' => '{"@type": "CollectionPage", "alternateName": ["Honeycomb Plise Perde", "Honeycomb Perde"], "keywords": "Honeycomb Plise Perde, Honeycomb Perde, Petekli Plise Perde"}',
            ],
        ],
    ],
];
