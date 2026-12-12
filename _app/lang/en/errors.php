<?php

declare(strict_types=1);

return [
    '401' => [
        'title' => 'Please Sign In',
        'description' => 'Sign in to your account to view this page.',
    ],
    '403' => [
        'title' => 'You Do Not Have Access to This Page',
        'description' => 'Make sure you are signed in with the right account.',
    ],
    '404' => [
        'title' => 'Page Not Found',
        'description' => 'The page you are looking for may have been moved or removed.',
    ],
    '410' => [
        'title' => 'This Content Is No Longer Available',
        'description' => 'You can browse similar products.',
    ],
    '419' => [
        'title' => 'Your Session Has Expired',
        'description' => 'For your security, refresh the page and try again.',
    ],
    '400' => [
        'title' => 'Invalid Request',
        'description' => 'We could not understand your request. Check the address and try again.',
    ],
    '405' => [
        'title' => 'This Action Is Not Allowed',
        'description' => 'This address cannot be opened this way. You can continue from the home page.',
    ],
    '408' => [
        'title' => 'The Request Timed Out',
        'description' => 'Your request could not be completed in time. Please try again.',
    ],
    '413' => [
        'title' => 'The Data Sent Is Too Large',
        'description' => 'What you sent is larger than allowed. Try again with a smaller file.',
    ],
    '414' => [
        'title' => 'The Address Is Too Long',
        'description' => 'The address you tried to open is too long. Try again with a shorter one.',
    ],
    '422' => [
        'title' => 'The Request Could Not Be Completed',
        'description' => 'We could not process the details you sent. Check them and try again.',
    ],
    '429' => [
        'title' => 'Too Many Attempts',
        'description' => 'Please try again in :wait.',
    ],
    '500' => [
        'title' => 'An Unexpected Error Occurred',
        'description' => 'We have logged the problem. Error code for support: :reference',
    ],
    '503' => [
        'title' => 'We\'ll Be Right Back',
        'description' => 'We will be back very soon.',
    ],
    'label' => 'Error :code',
    'unavailable' => [
        'title' => 'This Content Is Not Available in This Language',
        'description' => 'You can read it in the languages below.',
    ],
    'not_found' => [
        'search_title' => 'Let Us Help You Find It',
        'search_hint' => 'Type a product, category or page name and we will show the closest matches.',
        'popular' => 'Most Searched',
        'similar' => 'Were You Looking for This?',
        'categories' => 'Browse Categories',
        'help' => 'We Are Here to Help',
        'measure' => ['title' => 'Enter Your Measurements', 'text' => 'Type in your size and see the price instantly.'],
        'showroom' => ['title' => 'Showroom Appointment', 'text' => 'Book a visit to see the fabrics in person.'],
        'whatsapp' => ['title' => 'Message Us on WhatsApp', 'text' => 'Send your question and we will reply right away.'],
    ],
    'actions' => [
        'home' => 'Home',
        'admin_home' => 'Back to the Admin Panel',
        'retry' => 'Try Again',
        'refresh' => 'Refresh Page',
        'sign_in' => 'Sign In',
        'call' => 'Call',
        'whatsapp' => 'WhatsApp',
        'email' => 'Send an Email',
        'return_at' => 'Expected to be back: :time',
    ],
];
