<?php

declare(strict_types=1);

namespace App\Services\Analytics\MetaCapi;

use App\Settings\IntegrationSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Whether the stored Pixel id and Conversions API token are accepted, without sending an event: it only reads the Pixel's own id.
 * The token and Meta's answer body never leave this class; the message holds the HTTP status only.
 */
final readonly class MetaCapiCheck
{
    public function __construct(private IntegrationSettings $integrations) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function test(): array
    {
        $pixel = trim((string) $this->integrations->meta_pixel_id);
        $token = trim((string) $this->integrations->meta_capi_access_token);

        if ($pixel === '' || $token === '') {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.capi_none')];
        }

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(config()->integer('analytics.meta_capi.check_timeout_seconds'))
                ->get(config()->string('analytics.meta_capi.graph_url').'/'.config()->string('analytics.meta_capi.api_version').'/'.rawurlencode($pixel), ['fields' => 'id']);
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.capi_unreachable')];
        }

        return $response->successful()
            ? ['ok' => true, 'message' => (string) __('order_ops.connections.capi_ok')]
            : ['ok' => false, 'message' => (string) __('order_ops.connections.capi_refused', ['status' => $response->status()])];
    }
}
