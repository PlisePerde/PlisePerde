<?php

declare(strict_types=1);

return [
    'subject' => [
        'sale' => 'Your invoice has been issued, order :order',
        'return' => 'Your return invoice has been issued, order :order',
        'cancellation' => 'Your cancellation document has been issued, order :order',
    ],
    'heading' => [
        'sale' => 'Your invoice has been issued',
        'return' => 'Your return invoice has been issued',
        'cancellation' => 'Your cancellation document has been issued',
    ],
    'body' => 'The legal document for your order has been issued through our e-invoicing provider.',
    'number' => 'Document number',
    'order' => 'Order number',
    'amount' => 'Amount',
    'attached' => 'A PDF of the document is attached to this email.',
    'member_link' => 'You can find your documents at any time on the My Invoices page in your account.',
    'guest_link' => 'You can view your order details using the link below.',
    'view_invoices' => 'My Invoices',
    'view_order' => 'View Order',
    'footer' => ':brand · This message is about your order.',
    'file' => 'invoice-:number',
];
