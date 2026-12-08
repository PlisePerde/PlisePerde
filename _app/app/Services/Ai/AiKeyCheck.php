<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Settings\IntegrationSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Whether the stored AI key is accepted, without spending anything: it only lists the models (a read) and stores nothing.
 * The key and the provider's answer body never leave this class; the message holds the status code only.
 */
final readonly class AiKeyCheck
{
    public function __construct(private IntegrationSettings $integrations) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function test(): array
    {
        $key = trim((string) $this->integrations->ai_api_key);

        if ($key === '') {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.ai_none')];
        }

        try {
            $response = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => config()->string('ai.anthropic.api_version')])
                ->acceptJson()->timeout(config()->integer('ai.anthropic.check_timeout_seconds'))
                ->get(config()->string('ai.anthropic.models_endpoint'));
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.ai_unreachable')];
        }

        return $response->successful()
            ? ['ok' => true, 'message' => (string) __('order_ops.connections.ai_ok')]
            : ['ok' => false, 'message' => (string) __('order_ops.connections.ai_refused', ['status' => $response->status()])];
    }
}
