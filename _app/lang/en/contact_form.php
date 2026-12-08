<?php

declare(strict_types=1);

// The contact page form.
return [
    'title' => 'Write to us',
    'kinds' => ['message' => 'Send a message', 'callback' => 'Call me back'],
    'fields' => [
        'topic' => 'Topic',
        'name' => 'Your name',
        'email' => 'Email',
        'phone' => 'Phone',
        'preferred_time' => 'Best time to call',
        'message' => 'Your message',
    ],
    'attributes' => [
        'topic' => 'topic',
        'name' => 'name',
        'email' => 'email',
        'phone' => 'phone',
        'preferred_time' => 'preferred time',
        'message' => 'message',
    ],
    'send' => 'Send',
    'sent' => 'We have received your request and will get back to you soon.',
    'too_many' => 'Too many submissions.',
    'privacy' => 'Your details are used only to answer your request.',
];
