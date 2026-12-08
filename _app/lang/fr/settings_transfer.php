<?php

declare(strict_types=1);

return [
    'title' => 'Transfert des réglages',
    'help_title' => 'Déplacer les réglages vers une autre installation',
    'help' => 'Les réglages sont exportés dans un fichier JSON et importés dans une autre installation. Les valeurs chiffrées (clés, mots de passe) ne sont jamais écrites dans le fichier ; elles se saisissent à la main dans la nouvelle installation. Le fichier est vérifié avant l’import ; si une valeur est invalide, aucun réglage ne change.',
    'import' => 'Importer',
    'file' => 'Contenu du fichier de réglages',
    'file_hint' => 'Ouvrez le fichier JSON téléchargé dans un éditeur de texte et collez son contenu ici.',
    'export' => 'Exporter',
    'export_help' => 'Les valeurs chiffrées ne sont pas écrites dans le fichier.',
    'groups' => 'Groupes de réglages',
    'groups_hint' => 'Si aucun n’est choisi, tous les groupes sont exportés.',
    'include_critical' => 'Inclure les réglages critiques',
    'include_critical_hint' => 'L’adresse du site et le chemin d’administration sont écrits dans le fichier. Désactivé par défaut pour ne pas importer l’adresse d’un autre site.',
    'confirm_critical' => 'Appliquer aussi les clés qui modifient l’adresse du site ou le chemin d’administration : :keys',
    'critical_unconfirmed' => 'Les clés critiques nécessitent une confirmation distincte.',
    'check' => 'Vérifier le fichier',
    'apply' => 'Appliquer les changements',
    'apply_confirm' => 'Tous les changements du fichier vérifié sont appliqués ensemble. Continuer ?',
    'no_file' => 'Choisissez d’abord un fichier de réglages.',
    'unreadable' => 'Le fichier est illisible ou ne correspond pas au format de réglages de cette version.',
    'report' => '{0} Aucun réglage du fichier ne change (:ignored ignorés, :invalid invalides).|{1} 1 réglage va changer (:ignored ignorés, :invalid invalides).|[2,*] :count réglages vont changer (:ignored ignorés, :invalid invalides).',
    'applied' => '{1} 1 réglage importé.|[2,*] :count réglages importés.',
    'lists' => [
        'changes' => 'Réglages qui vont changer',
        'invalid' => 'Valeurs invalides (aucune n’est appliquée)',
        'ignored' => 'Réglages ignorés',
        'secrets' => 'Valeurs chiffrées à saisir à la main',
        'missing_files' => 'Fichiers absents de cette installation',
    ],
];
