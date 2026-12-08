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
            'title' => 'Erişilebilirlik Beyanı', 'slug' => 'erisilebilirlik', 'summary' => 'Sitenin erişilebilirlik durumu ve geri bildirim yolu.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Bu sayfa bir taslaktır. Başlıkların altını işletmenize ve ürünlerinize göre doldurun, sonra yayımlayın.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Hedeflenen Uyum Düzeyi'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Bilinen Eksikler'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Geri Bildirim ve İletişim'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Beyanın Tarihi'],
            ],
        ],
        'en' => [
            'title' => 'Accessibility Statement', 'slug' => 'accessibility', 'summary' => 'How accessible the site is and how to tell us about a barrier.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'This page is a draft. Fill in the sections for your shop and products, then publish it.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Target conformance level'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Known limitations'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Feedback and contact'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Date of this statement'],
            ],
        ],
        'de' => [
            'title' => 'Erklärung zur Barrierefreiheit', 'slug' => 'barrierefreiheit', 'summary' => 'Stand der Barrierefreiheit und Meldeweg.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Diese Seite ist ein Entwurf. Ergänzen Sie die Abschnitte für Ihren Shop und Ihre Produkte und veröffentlichen Sie sie dann.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Angestrebte Konformität'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Bekannte Einschränkungen'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Rückmeldung und Kontakt'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Datum der Erklärung'],
            ],
        ],
        'fr' => [
            'title' => 'Déclaration d’accessibilité', 'slug' => 'accessibilite', 'summary' => 'L’accessibilité du site et comment signaler un obstacle.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Cette page est un brouillon. Complétez les rubriques selon votre boutique et vos produits, puis publiez-la.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Niveau de conformité visé'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Limites connues'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Retour et contact'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Date de la déclaration'],
            ],
        ],
        'nl' => [
            'title' => 'Toegankelijkheidsverklaring', 'slug' => 'toegankelijkheid', 'summary' => 'Hoe toegankelijk de site is en hoe u een drempel meldt.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Deze pagina is een concept. Vul de onderdelen aan voor uw winkel en producten en publiceer daarna.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Nagestreefd conformiteitsniveau'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Bekende beperkingen'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Feedback en contact'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Datum van de verklaring'],
            ],
        ],
    ],
];
