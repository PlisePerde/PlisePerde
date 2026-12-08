<?php

declare(strict_types=1);

return [
    'action' => 'Créer la commande d’échange',
    'created' => 'Commande d’échange créée. Différence à payer par le client : :payable. Crédit de retour non utilisé : :excess.',
    'excess_pending_column' => 'Solde d’échange à verser',
    'excess_pending_filter' => 'Échanges avec solde non remboursé',
    'lines' => 'Lignes de commande',
    'add_line' => 'Ajouter une ligne',
    'variant' => 'Tissu/variante',
    'width' => 'Largeur (cm)',
    'height' => 'Hauteur (cm)',
    'options' => 'Options',
    'payment_method' => 'Mode de paiement',
    'methods' => [
        'bank_transfer' => 'Virement',
        'cash_on_delivery' => 'Paiement à la livraison',
    ],
];
