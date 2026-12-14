<?php

declare(strict_types=1);

/*
| Texts of the Markdown mirrors of the public utility pages (cart, search, sign-in …): id => title and lines; the first line is the
| purpose, the rest are what the visitor can do. Nothing here is per-visitor data (AI-04, AI-08).
*/
return [
    'cart' => [
        'title' => 'Cart',
        'lines' => [
            'The cart gathers the products you added with their measurements before you order. Its content is private to the visitor and is not shown in this mirror.',
            'See the size, quantity and price of each product you added.',
            'Change a quantity or remove a product.',
            'Continue to the checkout when you are ready.',
        ],
    ],
    'checkout' => [
        'title' => 'Checkout',
        'lines' => [
            'The checkout is the step where the cart becomes an order. You can order as a guest without an account; personal details are shown only inside the visitor’s own session.',
            'Enter your contact details and delivery address.',
            'Enter the billing details and choose a payment method.',
            'Accept the legal confirmations and complete the order.',
        ],
    ],
    'compare' => [
        'title' => 'Compare Products',
        'lines' => [
            'The comparison page shows the products you picked side by side, feature by feature. The selection is private to the visitor.',
            'Add products with the compare button on product and category pages.',
            'Review the differences in price, fabric and features.',
        ],
    ],
    'favorites' => [
        'title' => 'Favorites',
        'lines' => [
            'The favorites page lists the products you liked so you can return to them. The list is private to the visitor.',
            'Add a product with the heart icon on its card.',
            'Open a product from here or remove it from your favorites.',
        ],
    ],
    'search' => [
        'title' => 'Search',
        'lines' => [
            'The search page looks for a word across products, categories and guide articles, and suggests results as you type.',
            'Type the word you are looking for in the search box.',
            'Open a product, category or article from the results.',
        ],
    ],
    'order_lookup' => [
        'title' => 'Order Lookup',
        'lines' => [
            'The order lookup lets you check the status of your order without an account. Order details are not shown in this mirror.',
            'Enter the details given in your order confirmation.',
            'See the status and progress of the order.',
        ],
    ],
    'privacy_request' => [
        'title' => 'Personal Data Request',
        'lines' => [
            'This page is the form for exercising your rights over your personal data, such as access, correction or deletion.',
            'Choose the type of request and enter your contact details.',
            'Your request is received and, once your identity is verified, answered within the legal period.',
        ],
    ],
    'review_access' => [
        'title' => 'Write a Review',
        'lines' => [
            'This page is used to review a product you bought.',
            'Enter the details sent to you about your order.',
            'Once verified, you are taken to the review form.',
        ],
    ],
    'cookie_preferences' => [
        'title' => 'Cookie Preferences',
        'lines' => [
            'This page is where you choose which groups of cookies the site may use. Essential cookies are needed for the site to work.',
            'Switch each group of cookies on or off separately.',
            'You can change your choice on this page at any time.',
        ],
    ],
    'finder' => [
        'title' => 'Which Pleated Blind Suits Me',
        'lines' => [
            'This page helps you find the pleated blind that fits your needs through a few questions.',
            'Choose the room, your need for light and your wish for privacy.',
            'Suitable products are suggested; enter a size to see the price at once.',
        ],
    ],
    'samples' => [
        'title' => 'Fabric Samples',
        'lines' => [
            'This page lets you request fabric samples so you can see them at home before you buy.',
            'Choose the fabrics and colours you want.',
            'Enter your delivery details and send the request.',
        ],
    ],
    'version_history' => [
        'title' => 'Version History',
        'lines' => [
            'This page lists the version changes made to the site.',
        ],
    ],
    'auth_login' => [
        'title' => 'Sign In',
        'lines' => [
            'The sign-in page takes you to your customer account with your e-mail address and password. The account shows your orders, addresses, appointments and invoices.',
            'Enter your e-mail address and password.',
            'If you forgot your password, use the password reset page.',
        ],
    ],
    'auth_register' => [
        'title' => 'Sign Up',
        'lines' => [
            'The sign-up page creates a customer account. An account is not required; you can also order as a guest.',
            'Enter your name, e-mail address and a password.',
            'With an account you manage your orders and addresses in one place.',
        ],
    ],
    'auth_password_reset_request' => [
        'title' => 'Forgot Password',
        'lines' => [
            'If you forgot your password, this page sends you a link by e-mail to set a new one.',
            'Enter the e-mail address of your account.',
            'Set a new password with the link in the e-mail.',
        ],
    ],
];
