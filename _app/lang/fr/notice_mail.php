<?php

declare(strict_types=1);

return [
    'payment_link' => [
        'subject' => 'Lien de paiement pour votre commande : :number',
        'body' => 'Votre commande :number est en attente de paiement. Vous pouvez payer par carte en toute sécurité grâce au lien ci-dessous. Ce lien est temporaire et vous est strictement réservé ; merci de ne pas le partager.',
        'button' => 'Finaliser le paiement',
    ],
    'service_request_status' => [
        'subject' => 'Votre demande de service : :status',
        'body' => 'Votre demande de service est maintenant : :status.',
        'button' => 'Voir ma demande',
    ],
    'bounced' => ['title' => 'Votre adresse e-mail est injoignable', 'body' => 'Nos e-mails nous ont été retournés. Mettez votre adresse à jour pour recevoir les messages de commande.', 'link' => 'Mettre à jour mon adresse'],
];
