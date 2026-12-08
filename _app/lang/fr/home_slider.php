<?php

declare(strict_types=1);

/*
| The home page slider (spec 065 D): the storefront words, the default slides and the editor fields.
*/

return [
    'label' => 'À la une',
    'controls' => 'Commandes du diaporama',
    'default' => [
        'headline' => 'Sur mesure pour chaque fenêtre',
        'intro_text' => 'Indiquez la largeur et la hauteur ; votre store est coupé et confectionné à vos dimensions.',
    ],
    'admin' => [
        'block' => 'Diaporama',
        'autoplay' => 'Défilement automatique',
        'autoplay_help' => 'S’arrête tant que le visiteur le survole, le touche ou le met en pause. Ne défile pas si l’animation réduite est demandée.',
        'interval' => 'Durée par diapositive',
        'seconds' => 's',
        'slides' => 'Diapositives',
        'slides_help' => ':max diapositives au maximum. Le titre de la première diapositive visible est le titre de la page. Dans un titre, {marka} s’affiche comme votre slogan, ou votre nom de marque sans slogan.',
        'add' => 'Ajouter une diapositive',
        'enabled' => 'Afficher sur le site',
        'eyebrow' => 'Surtitre',
        'title' => 'Titre',
        'text' => 'Texte',
        'pictures' => 'Images',
        'desktop_image' => 'Image pour ordinateur',
        'desktop_image_help' => 'Format conseillé 3:2 (par exemple 1600 × 1067). Sans image, un fond quadrillé est affiché.',
        'mobile_image' => 'Image pour mobile',
        'mobile_image_help' => 'Format conseillé 1:1 (par exemple 960 × 960). Sans image, celle pour ordinateur est recadrée.',
        'image_alt' => 'Texte alternatif de l’image',
        'image_alt_help' => 'Décrivez l’image en une phrase dans cette langue ; les lecteurs d’écran la lisent.',
        'buttons' => ['primary' => 'Premier bouton', 'secondary' => 'Second bouton'],
        'button_label' => 'Texte du bouton',
        'button_url' => 'Lien du bouton',
        'untitled' => 'Nouvelle diapositive',
        'off_label' => ':title (masquée)',
        'defaults_help' => 'Le diaporama est ajouté en tête de la langue choisie si elle n’en a pas, les autres sections par défaut à la fin. Rien ne change sur le site avant la publication.',
        'upload' => [
            'title' => 'Importer une image',
            'file' => 'Fichier image',
            'name' => 'Nom de l’image',
            'name_help' => 'Un nom qui décrit l’image (par exemple store-plisse-salon). Il devient le nom du fichier. L’image apparaît dès que les copies réduites sont prêtes.',
            'duplicate' => 'Cette image était déjà dans la médiathèque ; cet enregistrement a été sélectionné : :file',
        ],
    ],
];
