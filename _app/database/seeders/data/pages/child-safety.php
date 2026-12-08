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
            'title' => 'Çocuk Güvenliği', 'slug' => 'cocuk-guvenligi', 'summary' => 'Kordon ve zincirli ürünlerde güvenli kullanım.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Bu sayfa bir taslaktır. Başlıkların altını işletmenize ve ürünlerinize göre doldurun, sonra yayımlayın.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Kordon ve Zincir Riski'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Güvenli Seçenekler'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Güvenlik Parçalarının Montajı'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Evde Alınacak Önlemler'],
            ],
        ],
        'en' => [
            'title' => 'Child Safety', 'slug' => 'child-safety', 'summary' => 'Safe use of products with cords and chains.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'This page is a draft. Fill in the sections for your shop and products, then publish it.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'The risk of cords and chains'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Safer options'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Fitting the safety devices'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Precautions at home'],
            ],
        ],
        'de' => [
            'title' => 'Kindersicherheit', 'slug' => 'kindersicherheit', 'summary' => 'Sicherer Umgang mit Schnüren und Ketten.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Diese Seite ist ein Entwurf. Ergänzen Sie die Abschnitte für Ihren Shop und Ihre Produkte und veröffentlichen Sie sie dann.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Gefahr durch Schnüre und Ketten'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Sicherere Varianten'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Montage der Sicherheitsteile'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Vorsorge zu Hause'],
            ],
        ],
        'fr' => [
            'title' => 'Sécurité des enfants', 'slug' => 'securite-des-enfants', 'summary' => 'Utilisation sûre des produits à cordons et chaînettes.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Cette page est un brouillon. Complétez les rubriques selon votre boutique et vos produits, puis publiez-la.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Le risque des cordons et chaînettes'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Options plus sûres'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Pose des dispositifs de sécurité'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Précautions à la maison'],
            ],
        ],
        'nl' => [
            'title' => 'Kindveiligheid', 'slug' => 'kindveiligheid', 'summary' => 'Veilig gebruik van producten met koorden en kettingen.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Deze pagina is een concept. Vul de onderdelen aan voor uw winkel en producten en publiceer daarna.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Het risico van koorden en kettingen'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Veiligere opties'],
                ['type' => 'heading', 'level' => 2, 'text' => 'De veiligheidsonderdelen monteren'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Voorzorg thuis'],
            ],
        ],
    ],
];
