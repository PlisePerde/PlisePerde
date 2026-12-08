<?php

declare(strict_types=1);

return [
    'order_shipped' => ':brand: your order :number has shipped. Track it: :link',
    'order_delivered' => ':brand: your order :number has been delivered. Thank you for choosing us.',
    'bank_transfer_reminder' => ':brand: we are still waiting for your bank transfer of :amount for order :number. IBAN: :iban. Payment deadline: :due. Please enter the order number as the payment reference.',
    'appointment_reminder' => ':brand: your appointment is on :when. See you then.',
    'abandoned_cart' => ':brand: Your cart is waiting: :link Opt out: :stop',
    'abandoned_cart_code' => ':brand: Your cart is waiting, your :value discount code :code (valid until :until, single use): :link Opt out: :stop',
    'order_received' => ':brand: We received your order :number. Track it: :link',
    'payment_link' => ':brand: You can pay order :number by card here: :link',
    'order_cancelled' => ':brand: Your order :number was canceled. Details: :link',
    'bank_transfer_instructions' => ':brand: Please transfer :amount for order :number. IBAN: :iban. Use the order number as the payment reference.',
    'bank_transfer_expired' => ':brand: Order :number was canceled because the payment time ran out. Details: :link',
    'appointment_status' => ':brand: Your appointment was :status. Date: :when',
    'appointment_states' => ['confirmed' => 'confirmed', 'rescheduled' => 'moved to a new date', 'cancelled' => 'canceled'],
    'order_in_production' => ':brand: Your order :number is now in production. Details: :link',
    'payment_failed' => ':brand: The payment for your order :number could not be taken. Try again here: :link',
    'delivery_date_changed' => ':brand: The delivery date of your order :number is now :date. Details: :link',
    'return_status' => ':brand: Your return request for order :number: :status. Details: :link',
    'return_states' => ['requested' => 'received', 'info_requested' => 'more information needed', 'approved' => 'approved', 'awaiting_shipment' => 'waiting for your parcel', 'received' => 'your parcel has arrived', 'rejected' => 'declined', 'exchanged' => 'exchange completed', 'cancelled_by_customer' => 'canceled'],
];
