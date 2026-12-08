<?php

declare(strict_types=1);

// Strings the installed package does not carry in this language yet; without them the main language would show through.
return [
    'column_manager' => [
        'position' => 'Position :position sur :count.',
        'position_in_group' => 'Position :position sur :count dans :group.',
        'reordered' => 'Colonne :column déplacée à la position :position sur :count.',
        'reordered_deferred' => 'Colonne :column déplacée à la position :position sur :count. Appliquez les colonnes pour enregistrer.',
        'reordered_in_group' => 'Colonne :column déplacée à la position :position sur :count dans :group.',
        'reordered_in_group_deferred' => 'Colonne :column déplacée à la position :position sur :count dans :group. Appliquez les colonnes pour enregistrer.',
        'actions' => [
            'move_up' => [
                'label' => 'Monter :column',
            ],
            'move_down' => [
                'label' => 'Descendre :column',
            ],
            'reorder' => [
                'label' => 'Réorganiser la colonne',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Enregistrement de la modification…',
            'saved' => 'Modification enregistrée.',
            'failure' => 'L’enregistrement n’a pas pu être confirmé. Actualisez la page avant de réessayer.',
            'unavailable' => 'Cet élément ne peut plus être modifié.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Oui',
                'false' => 'Non',
            ],
        ],
        'select' => [
            'loading_message' => 'Chargement…',
            'no_options_message' => 'Aucune option disponible.',
            'no_search_results_message' => 'Aucune option ne correspond à votre recherche.',
            'placeholder' => 'Sélectionnez une option',
            'searching_message' => 'Recherche…',
            'search_prompt' => 'Saisissez un terme pour rechercher',
        ],
    ],
    'actions' => [
        'reorder_record' => [
            'label' => 'Réorganiser l’élément :key',
        ],
        'move_record_up' => [
            'label' => 'Monter :label',
        ],
        'move_record_down' => [
            'label' => 'Descendre :label',
        ],
        'toggle_record_content' => [
            'label' => 'Déplier ou replier l’élément :key',
        ],
    ],
    'loading' => 'Chargement…',
    'reordering' => [
        'position' => ':label, position :position sur :count.',
        'moved' => ':label déplacé à la position :position sur :count.',
    ],
    'result_count' => '{0} Aucun résultat|{1} :count résultat|[2,*] :count résultats',
];
