<?php

declare(strict_types=1);

return [
    'open' => 'Voir les détails',
    'sample_reason' => 'La livraison du tissu a pris du retard.',
    'footer' => ':brand · Ce message concerne votre demande ou votre commande.',
    'cannot_fulfil' => [
        'subject' => 'Votre commande ne peut pas être exécutée, :number',
        'heading' => 'Votre commande ne peut pas être exécutée',
        'body' => 'Nous ne pouvons pas exécuter la commande :number. Motif : :reason Vos paiements sont remboursés dans un délai de :days jours à compter de cette notification.',
    ],
    'privacy_request_rejected' => [
        'subject' => 'Au sujet de votre demande relative aux données personnelles',
        'heading' => 'Votre demande n’a pas pu aboutir',
        'body' => 'Comme nous n’avons pas pu vérifier que la demande émane de vous, aucune donnée n’a été communiquée et rien n’a été modifié. Motif : :reason Vous pouvez présenter une nouvelle demande en justifiant de votre identité.',
    ],
    'privacy_request_answered' => [
        'subject' => 'Nous avons répondu à votre demande relative à vos données',
        'heading' => 'Votre demande est traitée',
        'body' => 'Numéro de demande : :number. Notre réponse : :answer',
    ],
    'privacy_request_refused' => [
        'subject' => 'Au sujet de votre demande relative à vos données',
        'heading' => 'Votre demande a été refusée',
        'body' => 'Numéro de demande : :number. Notre réponse motivée : :answer',
    ],
    'erasure_waiting' => [
        'subject' => 'Nous avons reçu votre demande de suppression',
        'heading' => 'La suppression de votre compte est en attente',
        'body' => 'Votre compte ne peut pas encore être supprimé car une commande, une demande de retour ou de service ou un remboursement est en cours. Votre demande est enregistrée ; le compte sera supprimé une fois ces opérations terminées et nous vous en informerons.',
    ],
];
