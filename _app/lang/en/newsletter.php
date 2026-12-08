<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Confirm your newsletter sign-up',
        'heading' => 'Confirm your email address',
        'body' => '{1} We received a request to sign up for our newsletter. To confirm that you want the newsletter sent to this email address, click the button below within :hours hour. If you did not make this request, you can ignore this message.|[0,*] We received a request to sign up for our newsletter. To confirm that you want the newsletter sent to this email address, click the button below within :hours hours. If you did not make this request, you can ignore this message.',
        'button' => 'Confirm My Sign-Up',
        'footer' => 'Sent on behalf of :brand.',
    ],
    'confirm' => [
        'title' => 'Newsletter Confirmation',
        'ask' => 'Do you confirm that you would like to receive promotions and news by email?',
        'button' => 'Yes, I Confirm',
        'done' => 'Thank you, your newsletter sign-up is confirmed.',
        'bad' => 'This confirmation link is invalid or has expired. Please sign up for the newsletter again.',
    ],
    'form' => [
        'title' => 'Newsletter',
        'intro' => 'Be the first to hear about new products and promotions.',
        'email' => 'Your email address',
        'agree' => 'I would like to receive promotions and news by email',
        'agree_required' => 'Check the email consent box to continue.',
        'notice' => 'Privacy notice on the processing of personal data',
        'submit' => 'Subscribe',
        'sent' => 'We received your request. If your address is not already subscribed, we have sent you a confirmation link; your sign-up is complete once you click it.',
        'too_many' => 'Too many attempts. Please try again shortly.',
    ],
];
