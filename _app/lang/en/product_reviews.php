<?php

declare(strict_types=1);

return [
    /** The word after the product name in the file name of a review photo (ASCII, it is part of the address). */
    'photo_file_word' => 'customer-photo',
    'card' => [
        'average' => 'Average rating:',
    ],
    'distribution' => [
        'label' => 'Rating Distribution',
        'stars' => '{1}:count Star|[2,*]:count Stars',
    ],
    'sort' => [
        'label' => 'Sort By',
        'newest' => 'Newest',
        'highest' => 'Highest Rating',
        'lowest' => 'Lowest Rating',
        'photos' => 'With Photos First',
    ],
    'photos_of' => 'Review photos by :author',
    'rating_of' => ':rating out of 5 stars',
    'written_in' => 'Written in :language',
    'choices' => 'Ordered Options',
    'more' => 'Show More',
    'page' => [
        'title' => 'Customer Reviews',
        'intro' => 'Store reviews from customers who have received their orders.',
        'empty' => 'There are no published store reviews yet.',
        'badge' => ':average / 5 · :count',
        'score' => ':average / 5',
        'store_label' => 'Store Reviews',
        'product_label' => 'Product Reviews',
        'all' => 'All Customer Reviews',
    ],
    'form' => [
        'store_title' => 'Rate Your Experience with Us',
        'store_intro' => 'Rate your ordering, delivery and communication experience.',
        'store_rating' => 'Overall Rating',
        'delivery' => 'Delivery',
        'communication' => 'Communication',
        'installation' => 'Installation',
        'not_rated' => 'No Rating',
        'store_body' => 'Your Store Review (optional)',
        'store_submit' => 'Send Store Review',
        'store_thanks' => 'Thank you. Your store review will be published after approval.',
        'optional' => 'optional',
    ],
];
