<?php

declare(strict_types=1);

// Optional customer mails: installation completed (CK-028), packed, partial shipment, newsletter welcome.
return [
    'installation' => [
        'subject' => 'Votre installation est terminée',
        'heading' => 'Votre installation est terminée',
        'body' => 'Notre équipe de pose a terminé l’intervention. Le bon de livraison vous parvient par un e-mail distinct ; pour toute question, répondez simplement à ce message.',
        'satisfaction' => 'Si vous nous faites part de votre expérience, vous nous aidez à améliorer notre service.',
        'action' => 'Donner Votre Avis',
        'footer' => ':brand · Ce message vous informe que votre intervention de pose est terminée.',
    ],
    'packed' => [
        'subject' => 'Votre commande est prête : :number',
        'heading' => 'Votre commande a été emballée',
        'body' => 'Votre commande (:number) a été emballée et est prête à être expédiée. Nous vous écrirons à nouveau, avec le suivi, dès qu’elle sera confiée au transporteur.',
    ],
    'partial' => [
        'subject' => 'Une partie de votre commande est en route : :number',
        'heading' => 'Une partie de votre commande a été expédiée',
        'body' => 'Une partie de votre commande (:number) a été confiée au transporteur avec le numéro de suivi :tracking. Les autres articles partent séparément ; nous vous préviendrons pour chaque envoi.',
    ],
    'newsletter_welcome' => [
        'subject' => 'Bienvenue dans notre newsletter',
        'heading' => 'Bienvenue dans notre newsletter',
        'body' => 'Merci pour votre inscription. Vous serez informé de nos nouveautés et de nos offres. Vous pouvez vous désinscrire à tout moment.',
        'unsubscribe' => 'Se Désinscrire',
        'footer' => ':brand · Vous recevez ce message commercial avec votre consentement.',
    ],
];
