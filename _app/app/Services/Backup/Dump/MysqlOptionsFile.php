<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

/**
 * A temporary MySQL client option file with mode 0600 so the password never appears in a process list or shell history.
 */
final readonly class MysqlOptionsFile
{
    private string $path;

    /**
     * @param  array<string, mixed>  $connection
     */
    public function __construct(array $connection, string $directory)
    {
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $path = tempnam($directory, 'my-');

        if ($path === false) {
            throw new DumpFailed('The MySQL option file could not be created.');
        }

        chmod($path, 0600);
        $lines = ['[client]'];

        foreach (['user' => 'username', 'password' => 'password', 'host' => 'host', 'port' => 'port', 'socket' => 'unix_socket'] as $option => $key) {
            $value = $connection[$key] ?? null;

            if ($value !== null && $value !== '') {
                $lines[] = $option.'="'.addcslashes((string) $value, '"\\').'"';
            }
        }

        file_put_contents($path, implode("\n", $lines)."\n");
        $this->path = $path;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function destroy(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }
}
