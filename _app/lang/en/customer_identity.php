<?php

declare(strict_types=1);

return [
    'dealer_prefix_invalid' => 'The prefix may contain only the capital letters A to Z.',
    'sms_code_off' => 'Codes by text message are switched off at the moment. Type your email address.',
    'sign_in_throttled' => 'Too many attempts. Try again in :seconds seconds.',
    'reset_throttled' => 'Too many requests. Try again in :seconds seconds.',
    'password_confirm_blocked' => 'Too many wrong attempts. Try again a little later.',
    'password_confirm_wrong' => 'The current password is wrong.',
    'phone_not_mobile' => 'Enter a mobile number that can receive text messages.',
    'profile' => [
        'language' => 'Preferred language',
        'language_help' => 'E-mails and documents are sent in this language.',
        'pending_email' => 'Your current address stays valid until you enter the code sent to :email.',
        'pending_phone' => 'Your current number stays valid until you enter the code sent to :phone.',
        'send_email_code' => 'Send code to the new email',
        'confirm_email' => 'Confirm new email',
        'cancel_pending' => 'Cancel pending change',
        'pending_cancelled' => 'The pending change was canceled.',
        'email_code_sent' => 'A verification code was sent to your new email address.',
        'email_changed' => 'Your email address was changed.',
        'phone_waiting' => 'Your current number stays valid until the new one is verified.',
        'consent_whatsapp' => 'I would like to receive offers and news on WhatsApp',
    ],
    'register' => [
        'privacy_notice' => 'You can read how your personal data is processed in the <a href=":url" target="_blank" rel="noopener" class="underline">:name</a>.',
    ],
    'security' => [
        'other_devices' => 'Sign out other devices',
        'other_devices_help' => 'Every session except this one is closed. Confirm with your current password or a code sent to your email.',
        'send_code' => 'Email me a code',
        'code_sent' => 'A code was sent to your email address.',
        'code_failed' => 'The code could not be sent. Try again shortly.',
        'code_invalid' => 'The code is wrong or has expired.',
        'code' => 'Email code',
        'other_devices_done' => 'Sessions on other devices were closed.',
    ],
    'reset_link_expired' => 'The password reset link has expired or is invalid. Request a new link.',
    'notice' => [
        'button' => 'Review account security',
        'password' => [
            'subject' => 'Your password was changed',
            'body' => 'The password of your account was changed. If you did not do this, reset your password at once and contact us.',
        ],
        'email' => [
            'subject' => 'Your email address was changed',
            'body' => 'The email address of your account was changed. If you did not do this, contact us at once.',
        ],
        'phone' => [
            'subject' => 'Your phone number was changed',
            'body' => 'The phone number of your account was changed. If you did not do this, change your password at once and contact us.',
        ],
    ],
    'erased' => [
        'subject' => 'Your account was deleted',
        'body' => 'As you asked, your account was deleted and your personal details were anonymized. Order and invoice records that the law requires are kept until the legal period ends.',
    ],
    'address' => [
        'country' => 'Country',
        'region' => 'State / region',
        'city' => 'City',
        'postal_invalid' => 'The postal code does not match the format of the chosen country.',
        'service_area' => 'Fitting and measuring available',
    ],
    'orders' => [
        'status_filter' => 'Status',
    ],
    'returns' => [
        'refund_done' => ':amount (paid)',
        'refund_pending' => ':amount (in progress)',
        'refund' => 'Refund',
    ],
    'guest_checkout_disabled' => 'Sign in or register to place an order.',
    'group_changed' => 'Your customer group changed, so the prices in your cart were updated. Please check the new total.',
];
