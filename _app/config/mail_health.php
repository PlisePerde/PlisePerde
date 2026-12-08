<?php

declare(strict_types=1);

return [
    /*
    | The resolver's own limits for one DNS question (RES_OPTIONS of the C library): seconds to wait for an answer and tries; PHP's
    | dns_get_record has no timeout argument, so the limit is set where the library reads it.
    */
    'dns_timeout_seconds' => 2,
    'dns_attempts' => 1,

    /*
    | Seconds an answer is remembered (an answer is a finding about DNS records the manager has just changed, so it is short), and the
    | shorter time a failed question is remembered so an offline machine does not wait again on every click.
    */
    'cache_seconds' => 600,
    'failure_cache_seconds' => 120,

    /*
    | DKIM selectors tried when the manager has not named one: the names the common mail services publish under.
    */
    'dkim_selectors' => ['default', 'selector1', 'selector2', 'google', 'k1', 'k2', 'mail', 's1', 's2', 'smtp', 'mandrill', 'mxvault', 'dkim'],
];
