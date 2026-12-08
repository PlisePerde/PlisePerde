<?php

declare(strict_types=1);

return [
    /*
    | Attempts of a stock transaction that meets a deadlock or a locked SQLite database (inventory.md, edge cases).
    */
    'transaction_attempts' => 3,

    /*
    | Upper bound of one stock quantity in base units (mm, mm², piece), so counter sums stay far from the 64-bit limit.
    */
    'max_quantity' => 1_000_000_000_000,
];
