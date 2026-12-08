<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Contracts\PaymentProvider;

/**
 * The API card drivers registered in `payments.providers`, keyed by their code. The fake driver never exists in production.
 */
final readonly class PaymentProviders
{
    private const string FAKE_CODE = 'fake';

    private const string FAKE_HOSTED_CODE = 'fakehosted';

    /**
     * @return array<string, PaymentProvider>
     */
    public function all(): array
    {
        $providers = [];

        foreach (config()->array('payments.providers') as $class) {
            $driver = app((string) $class);

            if ($driver instanceof PaymentProvider && ($driver->code() !== self::FAKE_CODE || ! app()->isProduction())) {
                $providers[$driver->code()] = $driver;
            }
        }

        return $providers;
    }

    public function find(string $code): ?PaymentProvider
    {
        return $this->all()[$code] ?? null;
    }

    /**
     * The driver that can refund a payment made through provider `$code`: an API driver, or the refund bridge of a hosted one.
     */
    public function refunder(string $code): ?PaymentProvider
    {
        return $this->find($code) ?? $this->hostedRefunders()[$code] ?? null;
    }

    /**
     * Every driver that can refund, keyed by code (the unknown-refund reconciler asks them again, SPY-04).
     *
     * @return array<string, PaymentProvider>
     */
    public function refunders(): array
    {
        return $this->all() + $this->hostedRefunders();
    }

    /**
     * The hosted drivers by code; the fake one never exists in production. A real provider without its keys has nothing to ask.
     *
     * @return array<string, HostedCheckoutProvider>
     */
    public function hosted(): array
    {
        $drivers = [];

        foreach (config()->array('payments.hosted') as $code => $definition) {
            if ($code === self::FAKE_HOSTED_CODE && app()->isProduction()) {
                continue;
            }

            $driver = app((string) $definition['class']);

            if ($driver instanceof HostedCheckoutProvider) {
                $drivers[$driver->code()] = $driver;
            }
        }

        return $drivers;
    }

    /**
     * @return array<string, PaymentProvider>
     */
    private function hostedRefunders(): array
    {
        return array_map(static fn (HostedCheckoutProvider $driver): PaymentProvider => new HostedRefundGateway($driver), $this->hosted());
    }
}
