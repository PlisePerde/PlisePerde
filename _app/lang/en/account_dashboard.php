<?php

declare(strict_types=1);

return [
    'greeting' => 'Hello, :name',
    'subtitle' => 'Manage your orders, appointments and account details here.',
    'dealer_code' => 'Dealer code :code',
    'actions' => [
        'title' => 'Waiting for You',
        'bank_transfer' => [
            'title' => 'Payment for order :number is pending',
            'detail' => 'Bank transfer deadline: :date. The order is canceled if it is not paid by then.',
            'label' => 'Payment Details',
        ],
        'appointment' => [
            'title' => 'Upcoming appointment: :kind',
            'detail' => ':date · :status',
            'label' => 'My Appointments',
        ],
        'reviews' => [
            'title' => '{1} :count product is waiting for your review|[2,*] :count products are waiting for your review',
            'detail' => 'Your experience helps other customers.',
            'label' => 'Write a Review',
        ],
        'returns' => [
            'title' => '{1} You have :count open return request|[2,*] You have :count open return requests',
            'detail' => 'Follow the status and refund details on the returns page.',
            'label' => 'My Returns',
        ],
        'service_requests' => [
            'title' => '{1} You have :count open service request|[2,*] You have :count open service requests',
            'detail' => 'See the stage and replies on the service page.',
            'label' => 'My Service Requests',
        ],
    ],
    'active_order' => [
        'title' => 'Where Is My Order?',
        'empty' => 'You have no order on its way right now.',
        'status' => 'Status',
        'carrier' => 'Tracking no.',
        'details' => 'Order Details',
    ],
    'recent_orders' => [
        'title' => 'Recent Orders',
        'all' => 'See all orders',
    ],
    'profile' => [
        'progress' => ':done of :total steps are done.',
        'done' => 'Done',
        'complete' => 'Complete',
        'benefit' => [
            'name' => 'Your orders and documents carry the right name.',
            'email' => 'Order news and password resets reach you safely.',
            'phone' => 'Sign in with your phone and let us reach you about delivery.',
            'phone_saved' => 'We can reach you easily about delivery and fitting.',
            'address' => 'Skip typing your address on your next order.',
            'consent' => 'You decide how you want to hear from us.',
        ],
        'title' => 'Complete Your Account',
        'percent' => 'Your account is :percent% complete',
        'missing' => [
            'phone_saved' => 'Add your phone number',
            'name' => 'Add your first and last name',
            'email' => 'Verify your e-mail address',
            'phone' => 'Verify your phone number',
            'address' => 'Save a delivery address',
            'consent' => 'Save your email and SMS consent preference',
        ],
    ],
    'help' => [
        'whatsapp_name' => 'WhatsApp',
        'phone' => 'Phone',
        'email' => 'Email',
        'hours' => 'Opening Hours',
        'title' => 'Need Help?',
        'subtitle' => 'Reach us about measuring, orders or installation.',
        'whatsapp' => 'Message us on WhatsApp',
    ],
    'quick' => [
        'windows' => 'My Windows',
        'title' => 'Quick Actions',
        'shop' => 'Continue Shopping',
        'measure' => 'Book a Measurement',
        'orders' => 'My Orders',
        'return' => 'Return Request',
        'service' => 'Service Request',
        'invoices' => 'My Invoices',
        'addresses' => 'My Addresses',
    ],
    'arrivals' => [
        'title' => 'New Arrivals',
        'subtitle' => 'The latest additions to the collection.',
    ],
];
