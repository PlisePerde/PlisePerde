<?php

declare(strict_types=1);

return [
    /** Most receipt files one transfer may hold (ODM-30 allows several; the limit stops a flood of uploads). */
    'max_receipts_per_payment' => 5,

    /** Hours between two reminders a staff member sends by hand for the same transfer (admin "Hatırlat"). */
    'manual_reminder_cooldown_hours' => 12,

    /** Folder on the private disk; one sub-folder per order public id. */
    'receipt_folder' => 'receipts',
];
