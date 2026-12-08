<?php

declare(strict_types=1);

// Status panels, the image fallback, the retry block and the async region.
return [
    'variants' => [
        'empty' => ['title' => 'Nothing here yet', 'message' => 'When there is something to show, it will appear here.'],
        'no_results' => ['title' => 'No results found', 'message' => 'Try a different search term or remove some filters.'],
        'error' => ['title' => 'Something went wrong', 'message' => 'We could not complete your request. Please try again.'],
        'offline' => ['title' => 'You are offline', 'message' => 'Check your internet connection and try again.'],
        'maintenance' => ['title' => 'We are doing maintenance', 'message' => 'The shop is being updated and will be back shortly.'],
        'forbidden' => ['title' => 'You do not have access', 'message' => 'Your account cannot open this page. Sign in with another account or contact us.'],
        'session_expired' => ['title' => 'Your session has expired', 'message' => 'For your security you were signed out. Sign in again to continue.'],
        'not_found' => ['title' => 'Page not found', 'message' => 'The page may have moved, or the address may have a typing error.'],
        'partial_failure' => ['title' => 'Part of this page could not load', 'message' => 'The rest of the page works. Try loading this part again.'],
        'rate_limited' => ['title' => 'Too many attempts', 'message' => 'Please wait a moment before you try again.'],
    ],
    'retry' => 'Try again',
    'retrying' => 'Trying again',
    'report' => 'Report a problem',
    'image' => ['unavailable' => 'Image unavailable', 'reload' => 'Reload image'],
    'async' => ['loading' => 'Loading'],
    'retry_block' => ['message' => 'This part could not be loaded.'],
];
