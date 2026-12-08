<?php

declare(strict_types=1);

return [
    'bank_transfer_reminder' => [
        'subject' => 'Nous attendons votre virement, :number',
        'heading' => 'Nous attendons votre virement',
        'body' => 'Nous n’avons pas encore reçu votre virement pour la commande :number. Pour que votre commande reste réservée, merci d’effectuer le paiement avant la date limite.',
        'note' => 'Si vous avez déjà payé, ignorez ce message ; votre commande part en fabrication dès que le paiement arrive sur notre compte.',
    ],
    'payment_confirmed' => [
        'subject' => 'Votre paiement est confirmé, :number',
        'heading' => 'Votre paiement est confirmé',
        'body' => 'Votre paiement de :amount pour la commande :number est confirmé. Votre commande est maintenant en préparation.',
    ],
];
