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
            'title' => 'Yardım Merkezi', 'slug' => 'yardim-merkezi', 'summary' => 'Ölçü, montaj, teslimat, iade ve bakım konuları.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Bu sayfa bir taslaktır. Başlıkların altını işletmenize ve ürünlerinize göre doldurun, sonra yayımlayın.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Ölçü Alma'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Montaj'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Teslimat'],
                ['type' => 'heading', 'level' => 2, 'text' => 'İade ve Servis'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Bakım ve Temizlik'],
            ],
        ],
        'en' => [
            'title' => 'Help Centre', 'slug' => 'help-centre', 'summary' => 'Measuring, fitting, delivery, returns and care.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'This page is a draft. Fill in the sections for your shop and products, then publish it.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Measuring'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Fitting'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Delivery'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Returns and service'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Care and cleaning'],
            ],
        ],
        'de' => [
            'title' => 'Hilfezentrum', 'slug' => 'hilfe', 'summary' => 'Messen, Montage, Lieferung, Rückgabe und Pflege.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Diese Seite ist ein Entwurf. Ergänzen Sie die Abschnitte für Ihren Shop und Ihre Produkte und veröffentlichen Sie sie dann.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Ausmessen'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Montage'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Lieferung'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Rückgabe und Service'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Pflege und Reinigung'],
            ],
        ],
        'fr' => [
            'title' => 'Centre d’aide', 'slug' => 'aide', 'summary' => 'Mesures, pose, livraison, retours et entretien.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Cette page est un brouillon. Complétez les rubriques selon votre boutique et vos produits, puis publiez-la.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Prise de mesures'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Pose'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Livraison'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Retours et service'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Entretien'],
            ],
        ],
        'nl' => [
            'title' => 'Helpcentrum', 'slug' => 'hulp', 'summary' => 'Meten, monteren, levering, retourneren en onderhoud.',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Deze pagina is een concept. Vul de onderdelen aan voor uw winkel en producten en publiceer daarna.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Opmeten'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Montage'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Levering'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Retourneren en service'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Onderhoud'],
            ],
        ],
    ],
];
