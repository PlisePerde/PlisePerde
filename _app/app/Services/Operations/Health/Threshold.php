<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

/**
 * The two levels of a metric (monitoring.md section 3, numbers in `config('ops_alert.thresholds')`): yellow is always P3, red
 * carries the metric's own severity. `above` means a value greater than the number reaches the level, `atLeast` an equal one too.
 */
final readonly class Threshold
{
    private function __construct(private int $yellow, private int $red, private bool $inclusive) {}

    public static function above(string $key): self
    {
        return self::read($key, false);
    }

    public static function atLeast(string $key): self
    {
        return self::read($key, true);
    }

    /**
     * @param  string  $message  `:value` and `:limit` are replaced
     */
    public function judge(int $value, string $code, string $redSeverity, string $message): ?HealthFinding
    {
        [$severity, $limit] = match (true) {
            $this->reaches($value, $this->red) => [$redSeverity, $this->red],
            $this->reaches($value, $this->yellow) => [HealthFinding::P3, $this->yellow],
            default => [null, 0],
        };

        return $severity === null ? null : new HealthFinding($severity, $code, strtr($message, [':value' => (string) $value, ':limit' => (string) $limit]));
    }

    private static function read(string $key, bool $inclusive): self
    {
        return new self(config()->integer('ops_alert.thresholds.'.$key.'.0'), config()->integer('ops_alert.thresholds.'.$key.'.1'), $inclusive);
    }

    private function reaches(int $value, int $limit): bool
    {
        return $this->inclusive ? $value >= $limit : $value > $limit;
    }
}
