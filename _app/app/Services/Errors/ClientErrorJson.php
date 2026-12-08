<?php

declare(strict_types=1);

namespace App\Services\Errors;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The JSON answer to a request the client got wrong (404, 403, 405 …): the status and a short message only. The framework's debug
 * rendering would add the exception class, file paths and a full trace to every unknown API address while APP_DEBUG is on (TD-251).
 */
final readonly class ClientErrorJson
{
    private const int FIRST_CLIENT_ERROR = 400;

    private const int FIRST_SERVER_ERROR = 500;

    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $exception instanceof HttpExceptionInterface || ! $this->wantsJson($request)) {
            return null;
        }

        $status = $exception->getStatusCode();

        if ($status < self::FIRST_CLIENT_ERROR || $status >= self::FIRST_SERVER_ERROR) {
            return null;
        }

        $message = $exception->getMessage() !== '' ? $exception->getMessage() : (string) (Response::$statusTexts[$status] ?? '');

        return response()->json(['message' => $message], $status, $exception->getHeaders());
    }

    private function wantsJson(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }
}
