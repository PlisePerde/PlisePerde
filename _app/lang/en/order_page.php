<?php

declare(strict_types=1);

// The order page in every state and the checkout note for a cart that changed.
return [
    'derived' => [
        'partially_shipped' => 'Partly shipped',
        'refunded' => 'Refunded',
        'partially_refunded' => 'Partly refunded',
        'refund_pending' => 'Refund Pending',
        'deposit_received' => 'Deposit Received',
        'payment_expired' => 'Expired',
    ],
    'payment_state' => [
        'awaiting' => 'Waiting for payment',
        'on_delivery' => 'Pay on delivery',
        'received' => 'Payment received',
        'failed' => 'Payment failed',
        'checking' => 'Payment being checked',
        'refunded' => 'Refunded',
        'partially_refunded' => 'Partly refunded',
    ],
    'failures' => [
        'declined' => 'Your payment was not approved. Check your card details and try again, use another card or pay by bank transfer.',
        'session_lost' => 'The payment form closed before it was finished. You can start the payment again.',
        'not_found_at_provider' => 'The payment provider has no record of a payment. You can start the payment again.',
        'amount_mismatch' => 'The amount collected did not match the order total; it will be refunded.',
    ],
    'checking' => 'Your payment is being checked. Please do not pay again until the result is clear; you will see it on this page and by email.',
    'cancel_reason_label' => 'Reason for cancellation',
    'cancel_reasons' => [
        'payment_expired' => 'The payment period expired',
        'customer_cancelled' => 'You canceled the order',
        'customer_edit' => 'You canceled the order to change it',
        'customer_request_approved' => 'Your cancellation request was approved',
        'cod_refused' => 'The delivery was not accepted',
        'consent_withdrawn' => 'The consent was withdrawn',
        'shop' => 'Canceled by the shop',
    ],
    'refund' => ':amount refunded (:date)',
    'production' => 'Preparation steps',
    'card' => [
        'pending' => 'The payment is not complete.',
    ],
    'countdown' => [
        'label' => 'Time left',
        'expired' => 'Time is up',
    ],
    'transfer' => [
        'amount' => 'Amount',
        'reference' => 'Reference to write in the description',
        'copy' => 'Copy',
        'copied' => 'Copied',
        'whatsapp' => 'Send the receipt on WhatsApp',
        'title' => 'Bank Transfer Details',
        'amount_due' => 'Amount to Pay',
        'whatsapp_message' => 'Here is the payment receipt for my order :number.',
    ],
    'last_movement' => 'Latest update: :date',
    'after_sales' => 'For a return or service request, use the contact options below or open a request from your account.',
    'reorder_title' => 'Order Again',
    'reorder_unavailable' => ':name is no longer on sale.',
    'summary' => [
        'title' => 'Order Summary',
        'date' => 'Order date',
        'quantity' => 'Quantity: :count',
        'contact' => 'Contact us',
        'payment_methods' => [
            'card' => 'Debit or credit card',
            'bank_transfer' => 'Bank transfer',
            'cash_on_delivery' => 'Cash on delivery',
        ],
        'totals' => [
            'subtotal' => 'Subtotal',
            'discount' => 'Discount',
            'shipping' => 'Shipping',
            'cash_on_delivery_fee' => 'Cash on delivery fee',
            'tax' => 'VAT included',
            'total' => 'Total',
        ],
        'addresses' => [
            'shipping' => 'Delivery address',
            'billing' => 'Billing address',
            'shipping_billing' => 'Delivery and billing address',
        ],
    ],
    'delivered_on' => 'Delivered on :date',
    'checkout' => [
        'cod_products' => 'Cash on delivery is not available for some products in your cart.',
        'payment_region' => 'This payment method is not offered in your region. Please choose another one.',
    ],
];
