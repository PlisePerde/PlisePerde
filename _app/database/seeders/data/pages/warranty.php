<?php

declare(strict_types=1);

/*
| An outline an editor fills in. It is seeded as a draft: a draft is never served, listed or indexed.
*/
return [
    'kind' => 'standard',
    'status' => 'draft',
    'locales' => [
        'tr' => [
            'title' => 'Garanti Koşulları', 'slug' => 'garanti-kosullari', 'summary' => 'Ürün bileşenlerinin garanti süresi ve kapsamı.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Bu sayfa bir taslaktır. Başlıkların altını işletmenize ve ürünlerinize göre doldurun, sonra yayımlayın.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Garanti Süreleri'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Garantinin Kapsadıkları'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Garantinin Kapsamadıkları'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Başvuru Nasıl Yapılır'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Yasal Haklarınız'],
            ],
        ],
        'en' => [
            'title' => 'Warranty Terms', 'slug' => 'warranty-terms', 'summary' => 'Warranty periods and cover of the product parts.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'This page is a draft. Fill in the sections for your shop and products, then publish it.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Warranty periods'],
                ['type' => 'heading', 'level' => 2, 'text' => 'What is covered'],
                ['type' => 'heading', 'level' => 2, 'text' => 'What is not covered'],
                ['type' => 'heading', 'level' => 2, 'text' => 'How to claim'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Your statutory rights'],
            ],
        ],
        'de' => [
            'title' => 'Garantiebedingungen', 'slug' => 'garantiebedingungen', 'summary' => 'Garantiedauer und Umfang der Produktteile.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Diese Seite ist ein Entwurf. Ergänzen Sie die Abschnitte für Ihren Shop und Ihre Produkte und veröffentlichen Sie sie dann.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Garantiedauer'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Was abgedeckt ist'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Was nicht abgedeckt ist'],
                ['type' => 'heading', 'level' => 2, 'text' => 'So melden Sie einen Fall'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Ihre gesetzlichen Rechte'],
            ],
        ],
        'fr' => [
            'title' => 'Conditions de garantie', 'slug' => 'conditions-de-garantie', 'summary' => 'Durée et étendue de la garantie des éléments.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Cette page est un brouillon. Complétez les rubriques selon votre boutique et vos produits, puis publiez-la.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Durées de garantie'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Ce qui est couvert'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Ce qui ne l’est pas'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Comment faire une demande'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Vos droits légaux'],
            ],
        ],
        'nl' => [
            'title' => 'Garantievoorwaarden', 'slug' => 'garantievoorwaarden', 'summary' => 'Garantietermijnen en dekking van de onderdelen.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Deze pagina is een concept. Vul de onderdelen aan voor uw winkel en producten en publiceer daarna.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Garantietermijnen'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Wat gedekt is'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Wat niet gedekt is'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Zo dient u een claim in'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Uw wettelijke rechten'],
            ],
        ],
    ],
];
