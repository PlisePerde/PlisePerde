<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\ReportsSmsDelivery;
use App\Data\Messaging\SmsResult;
use App\Services\Localization\TurkishText;
use App\Services\Operations\LiveMode;
use App\Settings\MessagingSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Netgsm SMS API v3 (official SDK netgsm/netgsm-sms-js, 2026): a bearer token from POST /auth/v3/token (username, password,
 * scope "sms"), then POST /sms/v3/send {sender, messages:[{text, recipient}], encoding, iysFilter, referenceId}. Recipients are
 * 90XXXXXXXXXX. The sandbox host sends no SMS and costs nothing; the live host is paid. Transactional messages never use the
 * İYS filter (IYS-03); commercial sends pass through ConsentGate before they get here. Delivery reports are pushed by Netgsm to
 * the address registered with `sms:register-webhook` and read by NetgsmDeliveryReports (BLD-50).
 */
final readonly class NetgsmSmsProvider implements ReportsSmsDelivery
{
    public function __construct(private MessagingSettings $settings, private NetgsmDeliveryReports $reports, private TurkishText $text) {}

    public function code(): string
    {
        return 'netgsm';
    }

    public function send(string $recipient, string $text, string $reference): SmsResult
    {
        $payload = [
            'sender' => (string) $this->settings->sms_sender_header,
            'messages' => [['text' => $text, 'recipient' => $this->localFormat($recipient)]],
            'encoding' => 'TURKISH',
            'iysFilter' => config()->string('messaging.netgsm.iys_filter'),
            'referenceId' => mb_substr($reference, 0, 50),
        ];

        try {
            $response = $this->authorized()->post($this->base().'/sms/v3/send', $payload);

            if ($response->status() === 401) {
                $this->forgetToken();
                $response = $this->authorized()->post($this->base().'/sms/v3/send', $payload);
            }
        } catch (ConnectionException) {
            // The job may already be queued: the caller must check the report with this reference before sending again.
            return new SmsResult(false, null, 'CONNECTION', true);
        }

        return $this->result($response);
    }

    public function parseDeliveryReports(string $rawBody, string $signature): ?array
    {
        return $this->reports->parse($rawBody, $signature);
    }

    /**
     * A bearer-authenticated request against the chosen host (sandbox or live), for the other calls of the same API.
     */
    public function api(): PendingRequest
    {
        return $this->authorized()->baseUrl($this->base());
    }

    public function balance(): ?int
    {
        try {
            $response = $this->authorized()->get($this->base().'/sms/v3/balance');
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        foreach ((array) $response->json('balance', []) as $entry) {
            if (is_array($entry) && $this->text->lower((string) ($entry['balance_name'] ?? '')) === $this->text->lower('Adet SMS')) {
                $amount = str_replace(',', '.', trim((string) ($entry['amount'] ?? '')));

                // The balance is a count of messages: whole messages only, the fraction is dropped.
                return is_numeric($amount) ? (int) bcadd($amount, '0', 0) : null;
            }
        }

        return null;
    }

    private function result(Response $response): SmsResult
    {
        $jobId = $response->json('jobId');

        if ($response->successful() && is_string($jobId) && (int) $response->json('accepted', 0) > 0) {
            return new SmsResult(true, $jobId);
        }

        $code = (string) ($response->json('code') ?? $response->json('rejectedItems.0.reason') ?? 'HTTP_'.$response->status());

        return new SmsResult(false, null, $code, $response->status() === 429 || $response->serverError());
    }

    private function authorized(): PendingRequest
    {
        return Http::timeout(config()->integer('messaging.netgsm.timeout_seconds'))->acceptJson()->withToken($this->token());
    }

    private function token(): string
    {
        $cached = Cache::get($this->tokenKey());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::timeout(config()->integer('messaging.netgsm.timeout_seconds'))->acceptJson()->post($this->base().'/auth/v3/token', [
            'username' => (string) $this->settings->netgsm_username, 'password' => (string) $this->settings->netgsm_password, 'scope' => 'sms',
        ]);
        $token = $response->successful() ? (string) $response->json('access_token') : '';

        if ($token !== '') {
            Cache::put($this->tokenKey(), $token, config()->integer('messaging.netgsm.token_ttl_seconds'));
        }

        return $token;
    }

    private function forgetToken(): void
    {
        Cache::forget($this->tokenKey());
    }

    private function tokenKey(): string
    {
        return 'netgsm:token:'.hash('sha256', $this->base().'|'.$this->settings->netgsm_username);
    }

    private function base(): string
    {
        if (LiveMode::refused($this->settings->netgsm_mode)) {
            // The last gate: no request may leave for the live host from a machine that is not production (ENT-08).
            throw new RuntimeException('Netgsm live mode is refused outside production.');
        }

        return $this->settings->netgsm_mode === 'live' ? config()->string('messaging.netgsm.live_url') : config()->string('messaging.netgsm.sandbox_url');
    }

    /**
     * +905550000001 -> 905550000001 (the carrier's local format); other countries keep "-" + country code + number.
     */
    private function localFormat(string $e164): string
    {
        $digits = ltrim($e164, '+');

        return str_starts_with($digits, '90') ? $digits : '-'.$digits;
    }
}
