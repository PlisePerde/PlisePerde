<?php

declare(strict_types=1);

/**
 * WhatsApp channel (docs/03-domain/notifications.md BLD-03, BLD-08, BLD-09; docs/08-legal/iys.md IYS-05).
 */
return [
    // "meta" is the Meta Cloud API driver; "fake" keeps everything in memory for local work and tests.
    'driver' => env('WHATSAPP_DRIVER', 'meta'),

    'base_url' => (require __DIR__.'/meta.php')['graph_url'],

    'graph_version' => (require __DIR__.'/meta.php')['graph_version'],

    // Click-to-chat address a visitor's WhatsApp app opens; the phone number in digits follows it.
    'chat_url' => 'https://wa.me/',

    /*
    | Answers that stop commercial WhatsApp messages (IYS-18): the quick-reply button of the templates and the plain words.
    */
    'opt_out_replies' => ['STOP', 'DUR', 'İPTAL', 'Bu iletileri durdur', 'Stop these messages', 'Diese Nachrichten stoppen', 'Arrêter ces messages', 'Deze berichten stoppen'],

    'timeout_seconds' => 15,

    'template_page_size' => 100,

    // Header that carries the HMAC-SHA256 of the raw body, signed with the Meta app secret.
    'signature_header' => 'X-Hub-Signature-256',

    // Shop language code => the language code the template is created with in Meta.
    'languages' => ['tr' => 'tr', 'en' => 'en_US', 'de' => 'de_DE', 'fr' => 'fr_FR', 'nl' => 'nl_NL'],

    // Meta template status => the status stored in `whatsapp_template_approvals`. Anything not listed cannot be sent.
    'template_statuses' => ['APPROVED' => 'approved', 'PENDING' => 'pending', 'IN_APPEAL' => 'pending', 'REJECTED' => 'rejected', 'PAUSED' => 'paused', 'DISABLED' => 'disabled'],

    // Commercial WhatsApp messages stay blocked until a lawyer confirms they fall under the İYS "MESAJ" scope (IYS-05, Q-113).
    'commercial_confirmed' => filter_var(env('WHATSAPP_COMMERCIAL_CONFIRMED', false), FILTER_VALIDATE_BOOLEAN),
];
