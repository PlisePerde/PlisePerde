<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Errors\ErrorReference;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every log line of a request carries the request id, the same value the error page shows (monitoring.md section 6,
 * AC-SEC-11). The context also travels into queued jobs the request dispatches.
 */
final readonly class AddLogRequestId
{
    public const string KEY = 'request_id';

    public function __construct(private ErrorReference $reference) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Context::add(self::KEY, $this->reference->value());

        return $next($request);
    }
}
