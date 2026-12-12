<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Store app user-agent token
    |--------------------------------------------------------------------------
    |
    | The iOS and Android shells (ADR-0799) append this token to the browser
    | identity. Pages are cached for everyone, so the page carries the token
    | and the script decides in the browser (install invitation, spec 092 R13).
    | It must match APP_AGENT_NAME in app/ios/Support/Config.xcconfig.
    */
    'agent_token' => env('APP_SHELL_AGENT_TOKEN', 'StoreApp'),

    'apns_timeout_seconds' => 15,

];
