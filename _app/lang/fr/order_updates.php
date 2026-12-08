<?php

declare(strict_types=1);

// Customer e-mails about a package.
return [
    'handed_over' => [
        'subject' => 'Votre colis est chez le transporteur, :number',
        'heading' => 'Votre colis est en route',
        'body' => 'Le colis portant le numéro de suivi :tracking de la commande :number a été remis au transporteur.',
    ],
    'out_for_delivery' => [
        'subject' => 'Votre colis est en cours de livraison, :number',
        'heading' => 'Votre colis arrive aujourd’hui',
        'body' => 'Le colis portant le numéro de suivi :tracking de la commande :number est en cours de livraison. Veuillez prévoir la présence d’une personne à l’adresse de livraison.',
    ],
    'delivered' => [
        'subject' => 'Votre colis a été livré, :number',
        'heading' => 'Votre colis a été livré',
        'body' => 'Le colis portant le numéro de suivi :tracking de la commande :number a été livré.',
    ],
    'delivery_failed' => [
        'subject' => 'Votre colis n’a pas pu être livré, :number',
        'heading' => 'La livraison a échoué',
        'body' => 'Le colis portant le numéro de suivi :tracking de la commande :number n’a pas pu être livré. Vous pouvez contacter le transporteur ou nous écrire.',
    ],
];
