<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Data\Ai\AiCompletion;
use App\Data\Ai\AiPrompt;
use App\Exceptions\Ai\AiContentException;
use App\Settings\IntegrationSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The Claude Messages API driver (ICR-55), spoken over plain HTTP because no new package is installed. The key is read from the
 * encrypted setting only here and never appears in a log or an exception (ICR-56).
 */
final readonly class AnthropicAiProvider implements AiProviderInterface
{
    public function __construct(private IntegrationSettings $integrations) {}

    public function complete(AiPrompt $prompt, ?string $model): AiCompletion
    {
        $key = trim((string) $this->integrations->ai_api_key);

        if ($key === '') {
            throw AiContentException::notConfigured();
        }

        $model ??= config()->string('ai.anthropic.default_model');
        $headers = ['x-api-key' => $key, 'anthropic-version' => config()->string('ai.anthropic.api_version')];
        $body = [
            'model' => $model,
            'max_tokens' => config()->integer('ai.anthropic.max_tokens'),
            'system' => $prompt->system,
            'messages' => [['role' => 'user', 'content' => $prompt->user]],
        ];

        // A request declined by a safety classifier is retried server side on the recommended fallback model, where supported.
        if (in_array($model, config()->array('ai.anthropic.fallback_models'), true)) {
            $headers['anthropic-beta'] = config()->string('ai.anthropic.fallback_beta');
            $body['fallbacks'] = 'default';
        }

        try {
            $response = Http::withHeaders($headers)->asJson()->acceptJson()->timeout(config()->integer('ai.anthropic.timeout_seconds'))
                ->post(config()->string('ai.anthropic.endpoint'), $body);
        } catch (ConnectionException) {
            Log::warning('AI provider unreachable.', ['provider' => 'anthropic']);

            throw AiContentException::providerFailed();
        }

        if (! $response->successful()) {
            Log::warning('AI provider refused the request.', ['provider' => 'anthropic', 'status' => $response->status(), 'error_type' => $response->json('error.type')]);

            throw AiContentException::providerFailed();
        }

        // The stop reason is checked before the content: a declined request answers 200 with nothing to use.
        if ($response->json('stop_reason') === 'refusal') {
            Log::warning('AI provider declined the request.', ['provider' => 'anthropic']);

            throw AiContentException::providerFailed();
        }

        $text = '';

        foreach ((array) $response->json('content') as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        $served = $response->json('model');

        return new AiCompletion($text, is_string($served) ? $served : $model, $this->tokens($response->json('usage.input_tokens')), $this->tokens($response->json('usage.output_tokens')));
    }

    private function tokens(mixed $count): ?int
    {
        return is_int($count) && $count >= 0 ? $count : null;
    }
}
