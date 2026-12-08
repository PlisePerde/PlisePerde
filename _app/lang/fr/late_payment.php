<?php

declare(strict_types=1);

return [
    'alert' => [
        'succeeded' => 'Le paiement de :amount reçu pour la commande :order a été remboursé.',
        'unknown' => 'Le remboursement du paiement de :amount reçu pour la commande :order a été lancé ; le résultat est en attente.',
        'failed' => 'Le paiement de :amount reçu pour la commande :order n’a pas pu être remboursé. Un remboursement manuel est nécessaire.',
        'manual' => 'Le paiement de :amount reçu pour la commande :order ne peut pas être remboursé automatiquement. Un remboursement manuel est nécessaire.',
    ],
    'cause' => [
        'order_closed' => 'Le paiement est arrivé après l’annulation de la commande ou l’expiration du délai de paiement. Le statut de la commande n’a pas été modifié.',
        'already_paid' => 'La commande était déjà payée ; il s’agit d’un second débit. Le statut de la commande n’a pas été modifié.',
        'amount_mismatch' => 'Le montant débité diffère du total de la commande. La commande reste en attente de paiement.',
    ],
];
