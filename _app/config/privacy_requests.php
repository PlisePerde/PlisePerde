<?php

declare(strict_types=1);

/*
| Data-subject requests (docs/04-database/data-retention.md RET-04, RET-12; docs/08-legal/kvkk-gdpr.md). Values that depend on a
| lawyer's confirmation (Q-67) are recommended defaults and can be overridden by the setting `retention.privacy_request_response_days`.
*/
return [
    // Days to answer a request when the setting is empty: the statutory maximum of KVKK m. 13 (recommended default).
    'response_days' => 30,

    // How long the link mailed to a guest stays valid.
    'verify_link_hours' => 48,

    // Seconds the overdue count on the navigation badge is cached (a count query on every admin page otherwise).
    'badge_cache_seconds' => 60,

    // Staff are warned this many days before a request's due date, and every day after it.
    'warn_days_before_due' => 5,
];
