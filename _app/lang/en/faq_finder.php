<?php

declare(strict_types=1);

return [
    'intro' => 'One box searches every question and answer on the site: pages, guides, categories and products.',
    'count' => '{1} :count Question|[0,*] :count Questions',
    'search' => [
        'label' => 'Search the Questions',
        'placeholder' => 'For example: fitting, measuring, delivery time',
        'found' => '{0} No matching answer.|{1} :count answer found.|[2,*] :count answers found.',
        'source' => 'Answered on:',
    ],
    'ask' => [
        'title' => 'No Answer Found?',
        'text' => 'The question goes to the team; the answer arrives at the e-mail address given.',
        'button' => 'Ask a Question',
    ],
    'empty' => [
        'title' => 'No Answer Matches This Search',
        'text' => 'Sending the question to the team takes a minute. The answer goes to the e-mail address given.',
    ],
    'form' => [
        'title' => 'Send a Question',
        'text' => 'The answer arrives by e-mail. The name and address never appear on the site.',
        'question' => 'Question',
        'name' => 'Full Name',
        'email' => 'E-mail',
        'email_hint' => 'Used only to send the answer.',
        'submit' => 'Send the Question',
        'cancel' => 'Cancel',
        'sent' => 'The question has reached the team. The answer will go to the e-mail address given.',
        'too_many' => 'Too many questions in a short time. Please try again a little later.',
    ],
];
