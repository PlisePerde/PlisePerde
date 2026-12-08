<?php

declare(strict_types=1);

// The contact page form.
return [
    'title' => 'Écrivez-nous',
    'kinds' => ['message' => 'Envoyer un message', 'callback' => 'Être rappelé'],
    'fields' => [
        'topic' => 'Sujet',
        'name' => 'Votre nom',
        'email' => 'E-mail',
        'phone' => 'Téléphone',
        'preferred_time' => 'Moment préféré pour l’appel',
        'message' => 'Votre message',
    ],
    'attributes' => [
        'topic' => 'sujet',
        'name' => 'nom',
        'email' => 'e-mail',
        'phone' => 'téléphone',
        'preferred_time' => 'moment préféré',
        'message' => 'message',
    ],
    'send' => 'Envoyer',
    'sent' => 'Votre demande est reçue. Nous vous répondrons rapidement.',
    'too_many' => 'Trop d’envois.',
    'privacy' => 'Vos données servent uniquement à répondre à votre demande.',
];
