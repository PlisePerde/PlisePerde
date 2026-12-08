<?php

declare(strict_types=1);

return [
    // A step that stayed "scheduled" this long (the run that claimed it died) is taken up again by the next run.
    'stuck_after_minutes' => 30,
    // OTM-23: at most this many "back in stock" e-mails leave per day (Istanbul calendar day).
    'back_in_stock_daily_limit' => 200,

    // OTM-23a: the notices go out in waves that follow the stock. Within one window at most this many people are told per unit
    // that can be sold, so a few returned pieces are not promised to everyone who waits; the next window reads the stock again.
    'back_in_stock_per_unit' => 3,
    'back_in_stock_wave_hours' => 24,

    // How long the confirmation link of a back-in-stock request stays valid; an unconfirmed request is closed after it (ADR 0028).
    'back_in_stock_confirm_hours' => 168,
    // YRM-06: used only while `automations.review_link_ttl_days` is empty. Provisional until Q-39 is answered; not a decision.
    'review_link_ttl_days_fallback' => 30,
    // Campaign parameters of the recovery link, the one link of a commercial message that leads to the shop.
    'abandoned_cart_utm' => ['utm_source' => 'reminder', 'utm_medium' => 'message', 'utm_campaign' => 'abandoned_cart'],

    // Minutes between two runs of `automations:bank-transfer-reminders`: an SMS due this close to the quiet hours is sent before them (OTM-53).
    'bank_transfer_reminder_scan_minutes' => 10,

    // OTM-50: hours after the order is placed, used while `automations.bank_transfer_reminder_offsets_hours` is empty (Q-39 recommended
    // series for the 24 hour transfer window: early, half way, two hours before it ends). Provisional; the setting wins.
    'bank_transfer_reminder_offsets_hours_fallback' => [2, 12, 22],

    // The one-time recovery code of an abandoned checkout (ADR-0074): its visible prefix and the internal title of the promotion behind it.
    'abandoned_cart_code_prefix' => 'SEPET-',
    'abandoned_cart_promotion_title' => 'Abandoned cart',
];
