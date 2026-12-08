<?php

declare(strict_types=1);

namespace App\Exceptions\Checkout;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * The same request key arrived with different content (HTTP 409).
 */
final class CheckoutConflictException extends RuntimeException
{
    /**
     * The status and message an uncaught conflict answers with (cart-orders.md: same key, other content).
     */
    public function render(Request $request): Response|JsonResponse
    {
        $message = (string) __('checkout_flow.conflict');

        return $request->expectsJson()
            ? new JsonResponse(['message' => $message], Response::HTTP_CONFLICT)
            : new Response(e($message), Response::HTTP_CONFLICT);
    }
}
