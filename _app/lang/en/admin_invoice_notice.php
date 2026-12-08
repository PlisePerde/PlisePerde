<?php

declare(strict_types=1);

return [
    'issued_on' => 'Issue date on the document',
    'issued_on_help' => 'Enter the date written on the document.',
    'mark_cancelled' => 'Mark as canceled',
    'mark_cancelled_help' => 'Use only for a document really canceled or refused at the integrator or portal. The customer can no longer download it and the order returns to the uninvoiced list.',
    'cancelled_on' => 'Cancellation date',
    'cancel_reason' => 'Reason for cancellation',
    'cancelled' => 'The document was recorded as canceled.',
    'cancel_refused' => 'The document is not in a state that allows this.',
    'status_cancelled' => 'The integrator reported the document is no longer valid; it was recorded as canceled.',
    'reissue' => 'Issue a new sale document in its place',
    'reissue_help' => 'A new document with the current order total is issued in place of the canceled or refused sale document. This can be done once per document.',
    'reissued' => 'A new sale document was requested.',
    'provider_mismatch' => 'The invoice was not issued with this provider; switch the e-invoice provider back to check its status.',
];
