<?php

declare(strict_types=1);

return [
    'file' => 'Fichier Excel ou CSV',
    'file_hint' => 'Liste (largeur_mm, hauteur_mm, montant) ou grille (largeurs sur la première ligne, hauteurs dans la première colonne). Si un fichier est envoyé, le champ de collage ci-dessous n’est pas utilisé.',
    'template' => 'Télécharger le modèle',
    'previous' => 'Montant en vigueur',
    'change' => 'Modification',
    'changes' => [
        'new' => 'Nouveau',
        'up' => 'Hausse',
        'down' => 'Baisse',
        'same' => 'Identique',
    ],
    'queued' => ':file a été mis en file d’attente. Vous serez averti lorsque le brouillon sera prêt.',
    'imported' => 'Un brouillon de grille tarifaire a été créé à partir de :file.',
    'rejected_file' => 'Impossible d’importer :file.',
    'reading' => 'Lecture du fichier en cours. L’aperçu s’affichera ici dès qu’il sera prêt.',
    'diff_summary' => 'Par rapport à la version en vigueur : :changed cellules changent, :added sont nouvelles, :removed sont supprimées.',
    'problems' => [
        'missing_cell' => 'Cellule manquante : :width × :height mm',
        'descending_step' => 'Les paliers doivent être saisis uniquement par ordre croissant',
        'does_not_cover' => 'Le tableau ne couvre pas la plus grande dimension du produit publié',
        'unreadable_file' => 'Le fichier n’a pas pu être lu ; seuls les formats .xlsx ou .csv sont acceptés.',
        'failed' => 'Le fichier n’a pas pu être lu à temps. Importez un fichier plus petit.',
        'too_many_rows' => 'Le fichier contient plus de lignes que la limite autorisée.',
    ],
];
