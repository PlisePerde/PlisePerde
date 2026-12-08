<?php

declare(strict_types=1);

// Strings the installed package does not carry in this language yet; without them the main language would show through.
return [
    'column_manager' => [
        'position' => 'Positie :position van :count.',
        'position_in_group' => 'Positie :position van :count in :group.',
        'reordered' => ':column verplaatst naar positie :position van :count.',
        'reordered_deferred' => ':column verplaatst naar positie :position van :count. Pas de kolommen toe om op te slaan.',
        'reordered_in_group' => ':column verplaatst naar positie :position van :count in :group.',
        'reordered_in_group_deferred' => ':column verplaatst naar positie :position van :count in :group. Pas de kolommen toe om op te slaan.',
        'actions' => [
            'move_up' => [
                'label' => ':column omhoog',
            ],
            'move_down' => [
                'label' => ':column omlaag',
            ],
            'reorder' => [
                'label' => 'Kolom herordenen',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Wijziging opslaan…',
            'saved' => 'Wijziging opgeslagen.',
            'failure' => 'Het opslaan kon niet worden bevestigd. Vernieuw de pagina voordat je het opnieuw probeert.',
            'unavailable' => 'Dit item kan niet meer worden bewerkt.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Ja',
                'false' => 'Nee',
            ],
        ],
    ],
    'actions' => [
        'reorder_record' => [
            'label' => 'Item :key herordenen',
        ],
        'move_record_up' => [
            'label' => ':label omhoog',
        ],
        'move_record_down' => [
            'label' => ':label omlaag',
        ],
        'toggle_record_content' => [
            'label' => 'Item :key uit- of inklappen',
        ],
    ],
    'loading' => 'Laden…',
    'reordering' => [
        'position' => ':label, positie :position van :count.',
        'moved' => ':label verplaatst naar positie :position van :count.',
    ],
    'result_count' => '{0} Geen resultaten|{1} :count resultaat|[2,*] :count resultaten',
];
