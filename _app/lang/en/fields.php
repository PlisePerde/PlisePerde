<?php

declare(strict_types=1);

return [
    'split' => [
        'more' => 'More Actions',
    ],
    'toggle' => [
        'on' => 'On',
        'off' => 'Off',
    ],
    'password' => [
        'show' => 'Show password',
        'hide' => 'Hide password',
        'shown' => 'Password shown.',
        'hidden' => 'Password hidden.',
        'caps_lock' => 'Caps Lock is on.',
        'strength' => 'Password strength',
        'strength_announce' => 'Password strength: :level.',
        'hint' => 'Use at least :min characters. Mixing letters, numbers and symbols makes it stronger.',
        'levels' => [
            'empty' => 'Not entered',
            '1' => 'Weak',
            '2' => 'Fair',
            '3' => 'Good',
            '4' => 'Strong',
        ],
    ],
    'otp' => [
        'digit' => 'Digit :number of :total',
        'complete' => 'Code entered.',
    ],
    'input' => [
        'clear' => 'Clear',
        'counter' => ':count / :max',
        'remaining' => 'Characters left: :count.',
        'limit' => 'Character limit reached.',
    ],
    'multi' => [
        'placeholder' => 'Search or choose',
        'remove' => 'Remove :label',
        'select_all' => 'Select All',
        'clear_all' => 'Clear All',
        'selected_list' => 'Selected Items',
        'selected_count' => ':count selected',
        'none_selected' => 'Nothing selected yet.',
        'added' => ':label added. :count selected.',
        'removed' => ':label removed. :count selected.',
        'max_reached' => 'You can select up to :max items.',
    ],
    'currency' => [
        'adjusted' => 'Amount adjusted to :amount.',
        'range_hint' => 'Between :min and :max.',
    ],
    'time' => [
        'hour' => 'Hour',
        'minute' => 'Minute',
    ],
    'date_range' => [
        'start' => 'Start Date',
        'end' => 'End Date',
        'presets' => 'Quick Ranges',
        'last_7' => 'Last 7 Days',
        'last_30' => 'Last 30 Days',
        'order_error' => 'The end date must not be before the start date.',
        'applied' => 'Range set from :start to :end.',
    ],
    'country' => [
        'placeholder' => 'Choose a country',
    ],
    'postal' => [
        'invalid' => 'Enter a valid postal code, for example :example.',
        'example' => 'Example: :example',
    ],
    'stepper' => [
        'status' => 'Step :current of :total, :label',
        'back' => 'Back',
        'next' => 'Next',
        'submit' => 'Submit',
        'review' => 'Review and Confirm',
        'review_hint' => 'Check your answers, then submit.',
        'blocked' => 'Check the fields marked below before you continue.',
        'submitting' => 'Sending your answers.',
        'empty_value' => 'Not provided',
        'confirmed' => 'Submitted',
    ],
];
