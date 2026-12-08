<?php

declare(strict_types=1);

return [
    'split' => [
        'more' => 'Autres actions',
    ],
    'toggle' => [
        'on' => 'Activé',
        'off' => 'Désactivé',
    ],
    'password' => [
        'show' => 'Afficher le mot de passe',
        'hide' => 'Masquer le mot de passe',
        'shown' => 'Mot de passe affiché.',
        'hidden' => 'Mot de passe masqué.',
        'caps_lock' => 'Le verrouillage des majuscules est activé.',
        'strength' => 'Robustesse du mot de passe',
        'strength_announce' => 'Robustesse du mot de passe : :level.',
        'hint' => 'Utilisez au moins :min caractères. Mêler lettres, chiffres et symboles le rend plus robuste.',
        'levels' => [
            'empty' => 'Non saisi',
            '1' => 'Faible',
            '2' => 'Moyen',
            '3' => 'Bon',
            '4' => 'Robuste',
        ],
    ],
    'otp' => [
        'digit' => 'Chiffre :number sur :total',
        'complete' => 'Code saisi.',
    ],
    'input' => [
        'clear' => 'Effacer',
        'counter' => ':count / :max',
        'remaining' => 'Caractères restants : :count.',
        'limit' => 'Limite de caractères atteinte.',
    ],
    'multi' => [
        'placeholder' => 'Rechercher ou choisir',
        'remove' => 'Retirer :label',
        'select_all' => 'Tout sélectionner',
        'clear_all' => 'Tout effacer',
        'selected_list' => 'Éléments sélectionnés',
        'selected_count' => 'Sélection : :count',
        'none_selected' => 'Rien de sélectionné pour le moment.',
        'added' => ':label ajouté. Sélection : :count.',
        'removed' => ':label retiré. Sélection : :count.',
        'max_reached' => 'Vous pouvez sélectionner jusqu’à :max éléments.',
    ],
    'currency' => [
        'adjusted' => 'Montant ajusté à :amount.',
        'range_hint' => 'Entre :min et :max.',
    ],
    'time' => [
        'hour' => 'Heure',
        'minute' => 'Minute',
    ],
    'date_range' => [
        'start' => 'Date de début',
        'end' => 'Date de fin',
        'presets' => 'Périodes rapides',
        'last_7' => '7 derniers jours',
        'last_30' => '30 derniers jours',
        'order_error' => 'La date de fin ne peut pas précéder la date de début.',
        'applied' => 'Période définie du :start au :end.',
    ],
    'country' => [
        'placeholder' => 'Choisir un pays',
    ],
    'postal' => [
        'invalid' => 'Saisissez un code postal valide, par exemple :example.',
        'example' => 'Exemple : :example',
    ],
    'stepper' => [
        'status' => 'Étape :current sur :total, :label',
        'back' => 'Retour',
        'next' => 'Suivant',
        'submit' => 'Envoyer',
        'review' => 'Vérifier et confirmer',
        'review_hint' => 'Vérifiez vos réponses, puis envoyez-les.',
        'blocked' => 'Vérifiez les champs signalés ci-dessous avant de continuer.',
        'submitting' => 'Envoi de vos réponses.',
        'empty_value' => 'Non renseigné',
        'confirmed' => 'Envoyé',
    ],
];
