<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Exceptions\Ai\AiContentException;
use App\Settings\IntegrationSettings;
use Illuminate\Contracts\Container\Container;

/**
 * Picks the driver named by `integrations.ai_provider` from `config/ai.php` (ICR-55). The key is read from the encrypted setting
 * only by the driver that needs it; nothing here logs or returns it.
 */
final readonly class AiProviders
{
    public function __construct(private IntegrationSettings $integrations, private Container $container) {}

    public function name(): ?string
    {
        $name = trim((string) $this->integrations->ai_provider);

        return $name !== '' && array_key_exists($name, $this->drivers()) ? $name : null;
    }

    public function model(): ?string
    {
        $model = trim((string) $this->integrations->ai_model);

        return $model === '' ? null : $model;
    }

    public function isConfigured(): bool
    {
        return $this->name() !== null;
    }

    /**
     * @throws AiContentException when no known driver is set
     */
    public function driver(): AiProviderInterface
    {
        $name = $this->name() ?? throw AiContentException::notConfigured();
        $driver = $this->container->make($this->drivers()[$name]);

        return $driver instanceof AiProviderInterface ? $driver : throw AiContentException::notConfigured();
    }

    /**
     * @return array<string, class-string<AiProviderInterface>>
     */
    private function drivers(): array
    {
        /** @var array<string, class-string<AiProviderInterface>> $drivers */
        $drivers = config('ai.providers');

        return $drivers;
    }
}
