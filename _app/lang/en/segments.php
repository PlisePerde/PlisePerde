<?php

declare(strict_types=1);

return [
    'title' => 'Customer segments',
    'name' => 'Name',
    'code' => 'Code',
    'match_mode' => 'Match',
    'modes' => ['all' => 'All rules', 'any' => 'Any rule'],
    'active' => 'Active',
    'rules' => 'Rules',
    'add_rule' => 'Add rule',
    'metric' => 'Measure',
    'metrics' => [
        'first_order' => 'First purchase (1 = no orders yet)',
        'order_count' => 'Number of orders',
        'total_spent_minor' => 'Total spent (:currency, incl. VAT)',
        'last_order_days_ago' => 'Days since the last order',
        'customer_group' => 'Customer group',
        'has_consent' => 'Has email consent (1 = yes)',
    ],
    'operator' => 'Operator',
    'operators' => ['eq' => 'Equals', 'gte' => 'At least', 'lte' => 'At most'],
    'value' => 'Value',
    'customer_group' => 'Customer group',
    'window_days' => 'Last days (empty means all time)',
    'members' => 'Members',
    'last_computed' => 'Last computed',
    'recompute' => 'Recompute',
    'recomputed' => '{1} :count customer is in the segment.|[0,*] :count customers are in the segment.',
];
