<?php

declare(strict_types=1);

// The contact page form.
return [
    'title' => 'Schreiben Sie uns',
    'kinds' => ['message' => 'Nachricht senden', 'callback' => 'Bitte um Rückruf'],
    'fields' => [
        'topic' => 'Thema',
        'name' => 'Ihr Name',
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'preferred_time' => 'Beste Zeit für den Anruf',
        'message' => 'Ihre Nachricht',
    ],
    'attributes' => [
        'topic' => 'Thema',
        'name' => 'Name',
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'preferred_time' => 'Anrufzeit',
        'message' => 'Nachricht',
    ],
    'send' => 'Senden',
    'sent' => 'Ihre Anfrage ist eingegangen. Wir melden uns bald.',
    'too_many' => 'Zu viele Sendungen.',
    'privacy' => 'Ihre Angaben werden nur zur Beantwortung Ihrer Anfrage verwendet.',
];
