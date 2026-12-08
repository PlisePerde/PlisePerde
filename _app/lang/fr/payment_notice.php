<?php

declare(strict_types=1);

return [
    'greeting' => 'Bonjour,',
    'view_order' => 'Voir la commande',
    'payment_failed' => [
        'subject' => 'Le paiement de la commande :number n’a pas abouti',
        'body' => 'Le paiement vérifié pour la commande :number n’a pas abouti et rien n’a été débité de votre carte. Vous pouvez réessayer depuis la page de la commande.',
    ],
    'cash_on_delivery' => [
        'subject' => 'Votre commande :number est reçue ; le paiement à la livraison attend confirmation',
        'body' => 'Votre commande :number est bien reçue. Notre équipe la confirme sous :hours heures ; elle est ensuite préparée et vous payez à la livraison. Aucun paiement n’est nécessaire maintenant. Vous suivez l’avancement sur la page de la commande.',
    ],
    'transfer_rejected' => [
        'subject' => 'Le virement de la commande :number n’a pas pu être confirmé',
        'body' => 'Nous n’avons pas pu confirmer le paiement envoyé pour la commande :number. Vous pouvez déposer un nouveau justificatif sur la page de la commande.',
        'short_body' => 'Il manque :amount sur le montant reçu pour la commande :number. Envoyez la différence sur le même compte puis déposez le justificatif sur la page de la commande.',
    ],
    'delivery_date' => [
        'subject' => 'La date de livraison de la commande :number a changé',
        'body' => 'La date de livraison au plus tard de la commande :number est désormais le :new au lieu du :old.',
        'reason' => 'Motif : :reason',
    ],
];
