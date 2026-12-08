<?php

declare(strict_types=1);

return [
    /*
    | Hosted card forms (PayTR and iyzico) can charge more than the order total when the customer picks an instalment plan: the provider's
    | signed `total_amount` then holds the order total plus the instalment fee (Q-64). While this is false (instalments are switched
    | off in the form request) such a notification is parked as an amount mismatch for reconciliation, as before. When Q-64 is
    | decided and instalments are opened, set it to true: the fee is recorded on the attempt and in the capture, never in the order.
    */
    'accept_hosted_surcharge' => false,

    /* Largest fee accepted over the order total, in basis points (3000 = 30 %); a larger difference is never an instalment fee. */
    'max_surcharge_basis_points' => 3000,
];
