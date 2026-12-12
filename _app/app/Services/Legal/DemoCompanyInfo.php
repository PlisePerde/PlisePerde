<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Settings\ContactSettings;
use App\Settings\LegalSettings;
use Spatie\LaravelSettings\Settings;

/**
 * The removable stand-in commercial details of `config/demo_company.php`. Filling touches only empty fields and clearing only
 * fields that still hold the stand-in value, so a real detail is never overwritten or removed.
 */
final readonly class DemoCompanyInfo
{
    public function __construct(private LegalSettings $legal, private ContactSettings $contact) {}

    /**
     * @return list<string> setting keys that hold a stand-in value now
     */
    public function present(): array
    {
        return array_keys(array_filter($this->values(), fn (string $value, string $key): bool => $this->read($key) === $value, ARRAY_FILTER_USE_BOTH));
    }

    public function isStandIn(string $key, ?string $value): bool
    {
        return $value !== null && ($this->values()[$key] ?? null) === $value;
    }

    /**
     * @return int fields filled
     */
    public function fill(): int
    {
        return $this->write(fn (string $key, string $value): bool => trim((string) $this->read($key)) === '', static fn (string $value, string $key): string => $value);
    }

    /**
     * @return int fields emptied
     */
    public function clear(): int
    {
        // Contact fields are not nullable (an empty string is "not set"); the legal fields are.
        return $this->write(fn (string $key, string $value): bool => $this->read($key) === $value, static fn (string $value, string $key): ?string => str_starts_with($key, 'contact.') ? '' : null);
    }

    /**
     * @param  callable(string, string): bool  $applies
     * @param  callable(string, string): ?string  $next
     */
    private function write(callable $applies, callable $next): int
    {
        $changed = 0;

        foreach ($this->values() as $key => $value) {
            if ($applies($key, $value)) {
                $this->settings($key)->{$this->property($key)} = $next($value, $key);
                $changed++;
            }
        }

        $this->legal->save();
        $this->contact->save();

        return $changed;
    }

    private function read(string $key): ?string
    {
        $value = $this->settings($key)->{$this->property($key)};

        return $value === null ? null : (string) $value;
    }

    private function settings(string $key): Settings
    {
        return str_starts_with($key, 'legal.') ? $this->legal : $this->contact;
    }

    private function property(string $key): string
    {
        return substr($key, strpos($key, '.') + 1);
    }

    /**
     * @return array<string, string>
     */
    private function values(): array
    {
        // Read as a whole: the keys themselves contain dots.
        return array_map(strval(...), config()->array('demo_company'));
    }
}
