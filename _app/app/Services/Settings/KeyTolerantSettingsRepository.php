<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use LogicException;
use ReflectionNamedType;
use ReflectionProperty;
use Spatie\LaravelSettings\Factories\SettingsRepositoryFactory;
use Spatie\LaravelSettings\Settings;
use Spatie\LaravelSettings\SettingsContainer;
use Spatie\LaravelSettings\SettingsRepositories\DatabaseSettingsRepository;

/**
 * Database settings repository that survives an APP_KEY change (SET-05): an encrypted value that cannot be decrypted any
 * more is read as "not configured" (null, or an empty array for array properties) instead of crashing every request.
 * The stored payload is left untouched, so restoring the old key brings the value back. Nothing of the payload is logged.
 */
final class KeyTolerantSettingsRepository extends DatabaseSettingsRepository
{
    /**
     * @return array<string, mixed>
     */
    public function getPropertiesInGroup(string $group): array
    {
        $properties = parent::getPropertiesInGroup($group);
        $class = $this->settingsClassOf($group);

        if ($class === null) {
            return $properties;
        }

        foreach ($class::encrypted() as $name) {
            if (isset($properties[$name]) && ! $this->canDecrypt($properties[$name])) {
                Log::warning('settings.undecryptable', ['group' => $group, 'property' => $name]);
                $properties[$name] = $this->standIn($class, $name);
            }
        }

        return $properties;
    }

    /**
     * The stored payloads exactly as the database holds them (JSON text, secrets still encrypted), for the optimistic lock of
     * the settings pages and the key rotation. Nothing else reads the table itself (HC-04).
     *
     * @return array<string, string> "group.name" => payload
     */
    public function rawPayloads(?string $group = null): array
    {
        return $this->getBuilder()->toBase()
            ->when($group !== null, static fn ($query) => $query->where('group', $group))
            ->orderBy('group')->orderBy('name')
            ->get(['group', 'name', 'payload'])
            ->mapWithKeys(static fn (object $row): array => [$row->group.'.'.$row->name => (string) $row->payload])
            ->all();
    }

    public function storeRawPayload(string $key, string $payload): void
    {
        [$group, $name] = explode('.', $key, 2);

        $this->getBuilder()->toBase()->where('group', $group)->where('name', $name)->update(['payload' => $payload, 'updated_at' => now()]);
    }

    /**
     * The repository the settings classes use, built the way the package builds it.
     */
    public static function configured(): self
    {
        $repository = SettingsRepositoryFactory::create();

        return $repository instanceof self ? $repository : throw new LogicException('The default settings repository must be the key tolerant one.');
    }

    private function canDecrypt(mixed $payload): bool
    {
        if (! is_string($payload)) {
            return false;
        }

        try {
            decrypt($payload);
        } catch (DecryptException) {
            return false;
        }

        return true;
    }

    /**
     * What the package should decrypt in place of the unreadable payload: null, or an encrypted empty array when the
     * property is a non-nullable array (the package decrypts every encrypted property it reads).
     *
     * @param  class-string<Settings>  $class
     */
    private function standIn(string $class, string $name): ?string
    {
        $type = new ReflectionProperty($class, $name)->getType();

        return $type instanceof ReflectionNamedType && $type->getName() === 'array' && ! $type->allowsNull() ? Crypt::encrypt([]) : null;
    }

    /**
     * @return class-string<Settings>|null
     */
    private function settingsClassOf(string $group): ?string
    {
        /** @var class-string<Settings> $class */
        foreach (app(SettingsContainer::class)->getSettingClasses() as $class) {
            if ($class::group() === $group) {
                return $class;
            }
        }

        return null;
    }
}
