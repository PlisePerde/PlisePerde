<?php

declare(strict_types=1);

return [
    /*
    | Days a relay event id is remembered so a redelivered event does not send a second customer mail (order status).
    */
    'event_marker_days' => 7,

    /*
    | Days the "purchase suggestions already announced today" marker lives; longer than a day so a late retry still finds it.
    */
    'suggestion_day_marker_days' => 2,

    /*
    | Dates of the example data in the template preview and test-send (never sent to a customer).
    */
    'sample_appointment_offset_days' => 3,

    /*
    | Longest text (HTML of the editor) staff may add to one e-mail template in one language (CK-028).
    */
    'staff_text_max_length' => 8000,

    /*
    | Versions of one template text the history window lists (the older ones stay stored).
    */
    'staff_text_history_limit' => 20,
];
