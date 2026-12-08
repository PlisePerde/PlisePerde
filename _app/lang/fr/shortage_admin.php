<?php

declare(strict_types=1);

return [
    'title' => 'Pénuries de matériaux',
    'material' => 'Matériau',
    'order' => 'Commande',
    'quantity' => 'Quantité',
    'expected' => 'Date prévue',
    'lead_days' => 'Délai (jours)',
    'status' => 'Statut',
    'created' => 'Créée',
    'allocate' => 'Couvrir depuis le stock',
    'allocate_confirm' => 'Cette action couvre depuis le stock tous les manques ouverts de ce matériau, pas seulement cette ligne. Continuer ?',
    'cancel' => 'Annuler',
    'allocated' => 'Pénuries couvertes : :count',
    'cancelled' => 'Pénurie annulée.',
    'not_allowed' => 'Impossible : la pénurie n’est plus ouverte.',
    'empty' => 'Aucune rupture de matière ouverte',
    'empty_description' => 'Les lignes de commande que le stock ne couvre pas sont listées ici.',
    'statuses' => [
        'open' => 'Ouverte',
        'covered' => 'Couverte',
        'cancelled' => 'Annulée',
    ],
];
