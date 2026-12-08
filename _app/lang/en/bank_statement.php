<?php

declare(strict_types=1);

return [
    'title' => 'Bank movements', 'model' => 'Bank movement',
    'booked_on' => 'Booking date', 'amount' => 'Amount', 'description' => 'Description', 'payer' => 'Sender', 'suggestion' => 'Suggested order',
    'statuses' => ['open' => 'Waiting', 'matched' => 'Matched', 'dismissed' => 'Set aside'],
    'strengths' => ['reference_amount' => 'order number and amount match', 'reference' => 'order number matches, amount differs', 'amount' => 'only the amount matches'],
    'import_help' => 'CSV or Excel export of the bank. The header row needs these columns: :required. Optional column: :optional. Outgoing money is left out.',
    'approve' => 'Approve', 'approve_help' => 'The chosen transfer is approved with the amount and date of this movement. It is not approved if the amount is below the order amount; use the bank transfer screen then.',
    'dismiss' => 'Set aside', 'dismiss_help' => 'The movement is linked to no order and leaves the waiting list.',
    'approved' => 'Transfer approved', 'dismissed' => 'Movement set aside', 'refused' => 'Nothing was done: the record changed meanwhile or the amount is too low.',
    'empty' => 'No bank movement is waiting',
];
