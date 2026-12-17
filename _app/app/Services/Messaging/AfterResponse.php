<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Closure;

use function Illuminate\Support\defer;

/**
 * A notice that must never hold up the page it is about (ADR-0835, KUY-19): the visitor or the staff member gets the answer first,
 * and the mail goes out right after, in the same PHP process, once the server has closed the response (FastCGI or LiteSpeed).
 * Only a send whose failure is already reported and never undoes the change may come here; a send whose failure the person must
 * see (a verification link, a payment link a staff member sends) stays in the request. In a console command or a queued job the
 * send runs when that command or job ends. A response that ends in an error still sends: the change it tells about was committed.
 */
final class AfterResponse
{
    /**
     * @param  Closure(): void  $send
     */
    public static function run(Closure $send): void
    {
        defer($send)->always();
    }
}
