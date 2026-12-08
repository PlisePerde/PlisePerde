<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Services\Localization\TurkishText;
use SplFileObject;

/**
 * Looks for credential-shaped assignments (`password=...`, `Authorization: ...`) in log files (OPS-02-0387).
 * A hit names the file, the line and the key only; the value is never read back into a report.
 */
final class LogSecretScanner
{
    private const string PATTERN = '/(?<key>password|secret|api[_-]?key|token|authorization)["\']?\s*[:=]\s*["\']?(?<value>[^\s"\',;]+)/i';

    private const array HARMLESS_VALUES = ['[redacted]', '***', '********', 'null', 'true', 'false', 'string', 'array', 'object'];

    /**
     * @return list<string> "file:line key" entries
     */
    public function scan(string $directory): array
    {
        $hits = [];

        foreach (glob(rtrim($directory, '/').'/*.log') ?: [] as $path) {
            $file = new SplFileObject($path);

            foreach ($file as $number => $line) {
                if (is_string($line) && ($key = $this->leakedKey($line)) !== null) {
                    $hits[] = basename($path).':'.($number + 1).' '.$key;
                }
            }
        }

        return $hits;
    }

    private function leakedKey(string $line): ?string
    {
        if (preg_match_all(self::PATTERN, $line, $matches, PREG_SET_ORDER) < 1) {
            return null;
        }

        $text = app(TurkishText::class);

        foreach ($matches as $match) {
            $value = $text->lower($match['value'], 'en');

            if (! in_array($value, self::HARMLESS_VALUES, true) && ! str_starts_with($value, '$') && ! str_starts_with($value, '[')) {
                return $text->lower($match['key'], 'en');
            }
        }

        return null;
    }
}
