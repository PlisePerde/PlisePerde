<?php

declare(strict_types=1);

namespace App\Services\Development;

use Illuminate\Foundation\Console\ServeCommand;

/**
 * `php artisan serve` forwards only a short allow-list of shell variables to the server it starts, so
 * `DB_DATABASE=copy.sqlite php artisan serve` silently served the developer's main database (TD-001).
 * The framework exposes the list as a public static property: the project extends it, nothing in vendor changes.
 */
final class ServeEnvironment
{
    /** @var list<string> */
    public const array FORWARDED = [
        'DB_CONNECTION',
        'DB_DATABASE',
        'DB_HOST',
        'DB_PORT',
        'DB_USERNAME',
        'DB_PASSWORD',
        'APP_URL',
        'MAIL_MAILER',
        'QUEUE_CONNECTION',
        'CACHE_STORE',
        'SESSION_DRIVER',
    ];

    /** Adds the data-source variables to what the serve command forwards; never on a live server. */
    public static function extend(bool $isProduction): void
    {
        if ($isProduction) {
            return;
        }

        ServeCommand::$passthroughVariables = array_values(array_unique([...ServeCommand::$passthroughVariables, ...self::FORWARDED]));
    }
}
