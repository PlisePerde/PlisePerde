<?php

declare(strict_types=1);

return [
    'store' => [
        'title' => 'Report Your Payment',
        'file' => 'Transfer receipt',
        'hint' => 'PDF, JPG, PNG, or WebP. If you have made the payment, upload your transfer receipt or simply select "I Have Paid."',
        'upload' => 'Upload Transfer Receipt',
        'paid' => 'I Have Paid',
        'under_review' => 'We have recorded your payment notice. We will confirm your order as soon as the transfer reaches our account.',
        'rejected' => 'We could not confirm the transfer. Please upload a new transfer receipt.',
        'too_many' => 'Too many attempts. Please try again shortly.',
        'refused' => 'This action is not available right now. The receipt file could not be read, is too large, or you have reached the maximum number of receipts.',
    ],
    'admin' => [
        'reused_short' => 'The same file is also on another order',
        'reused_heading' => 'This receipt is also used on another order',
        'reused' => 'The same file is attached to these orders too: :orders. Check the bank movement before approving; one transfer may have paid two orders.',
        'receipts_count' => 'Number of receipts',
        'review_overdue' => 'Review overdue',
        'download' => 'Download Receipt',
        'choose' => 'Receipt',
    ],
];
