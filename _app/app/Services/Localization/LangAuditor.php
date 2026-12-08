<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Support\Arr;

/**
 * Compares every active language folder with the default language (CEV-16, CEV-21, CEV-33…CEV-35, AC-TR-08, translation.md
 * section 9): missing files, missing or extra keys, empty values, differing placeholders or HTML tags, values left in the
 * default language, fragments that still carry default-language letters, counted texts without plural forms and keys the
 * code asks for that no language defines. French spacing is reported as a warning.
 */
final readonly class LangAuditor
{
    private LangAuditRules $rules;

    public function __construct(private Locales $locales, private string $langPath, ?LangAuditRules $rules = null, private ?LangKeyUsage $usage = null)
    {
        $this->rules = $rules ?? LangAuditRules::fromConfig();
    }

    /**
     * @return list<string> human-readable problems that fail the gate; empty means the languages are consistent
     */
    public function audit(): array
    {
        return array_values(array_map(
            static fn (LangFinding $finding): string => $finding->message,
            array_filter($this->findings(), static fn (LangFinding $finding): bool => $finding->fails()),
        ));
    }

    /**
     * The same checks for one language, whether it is switched on or not.
     *
     * @return list<string>
     */
    public function auditLanguage(string $code): array
    {
        return $code === $this->locales->default()->code ? [] : array_values(array_map(
            static fn (LangFinding $finding): string => $finding->message,
            array_filter($this->findings($code), static fn (LangFinding $finding): bool => $finding->fails()),
        ));
    }

    /**
     * @param  string|null  $only  one language (active or not); null audits every active language and the code
     * @return list<LangFinding>
     */
    public function findings(?string $only = null): array
    {
        $default = $this->locales->default()->code;
        $codes = $only === null ? $this->locales->codes() : [$only];
        $findings = [];

        foreach ($codes as $code) {
            if (! is_dir($this->langPath.'/'.$code)) {
                $findings[] = LangFinding::error("lang/{$code}/ is missing.", null, 'missing_folder');
            }
        }

        foreach ($this->files($default) as $file) {
            $reference = $this->flatten($this->load($default, $file));

            // The admin panel is Turkish only (Q-29): a catalog that exists in the default language alone is checked for empty values, not translated.
            if (in_array($file, config()->array('lang_audit.default_language_only_files'), true)) {
                foreach ($only === null || $only === $default ? $reference : [] as $key => $text) {
                    if (trim($text) === '') {
                        $findings[] = LangFinding::error("lang/{$default}/{$file}.php: empty value for {$key}.", null, 'empty', ['file' => $file, 'key' => $key]);
                    }
                }

                continue;
            }

            foreach ($codes as $code) {
                if ($code === $default || ! is_dir($this->langPath.'/'.$code)) {
                    continue;
                }

                array_push($findings, ...$this->compare($file, $code, $reference, $default));
            }
        }

        if ($only === null) {
            array_push($findings, ...$this->undefinedKeys($default));
        }

        return $findings;
    }

    /**
     * @param  array<string, string>  $reference
     * @return list<LangFinding>
     */
    private function compare(string $file, string $code, array $reference, string $default): array
    {
        $path = $this->langPath."/{$code}/{$file}.php";

        if (! is_file($path)) {
            return [LangFinding::error("lang/{$code}/{$file}.php is missing.", null, 'missing_file', ['file' => $file])];
        }

        $translated = $this->flatten($this->load($code, $file));
        $counted = array_flip($this->usage?->counted() ?? []);
        $findings = [];

        foreach ($reference as $key => $text) {
            if (! array_key_exists($key, $translated)) {
                $findings[] = LangFinding::error("lang/{$code}/{$file}.php: missing key {$key}.", $text, 'missing_key', ['file' => $file, 'key' => $key]);

                continue;
            }

            array_push($findings, ...$this->valueIssues("lang/{$code}/{$file}.php", $key, $text, $translated[$key], $code, $default));

            if (isset($counted[$file.'.'.$key]) && ! str_contains($translated[$key], '|')) {
                $findings[] = LangFinding::error("lang/{$code}/{$file}.php: {$key} is counted with trans_choice() but has no plural forms.", $text, 'plural', ['file' => $file, 'key' => $key]);
            }
        }

        foreach (array_diff_key($translated, $reference) as $key => $unused) {
            $findings[] = LangFinding::extra("lang/{$code}/{$file}.php: extra key {$key}.", ['file' => $file, 'key' => $key]);
        }

        return $findings;
    }

    /**
     * @return list<LangFinding>
     */
    private function valueIssues(string $path, string $key, string $source, string $value, string $code, string $default): array
    {
        $context = ['file' => basename($path, '.php'), 'key' => $key];

        if (trim($value) === '') {
            return [LangFinding::error("{$path}: empty value for {$key}.", $source, 'empty', $context)];
        }

        $findings = [];

        if ($this->placeholders($source) !== $this->placeholders($value)) {
            $findings[] = LangFinding::error("{$path}: placeholders of {$key} differ from the default language.", $source, 'placeholders', $context);
        }

        if ($this->tags($source) !== $this->tags($value)) {
            $findings[] = LangFinding::error("{$path}: HTML tags of {$key} differ from the default language.", $source, 'tags', $context);
        }

        if ($value === $source && ! $this->rules->mayEqualDefault($value, $code)) {
            $findings[] = LangFinding::error("{$path}: {$key} is still the default-language text.", $source, 'untranslated', $context);
        } elseif ($value !== $source && $this->rules->hasSourceOnlyLetter($value, $default)) {
            $findings[] = LangFinding::error("{$path}: {$key} holds default-language letters.", $source, 'source_letters', $context);
        }

        if ($this->rules->breaksSpacing($value, $code)) {
            $findings[] = LangFinding::warning("{$path}: {$key} puts a breaking or wide space before punctuation (translation.md section 4.3).");
        }

        return $findings;
    }

    /**
     * A key the code writes literally that the default language does not hold (only files the project owns are judged).
     *
     * @return list<LangFinding>
     */
    private function undefinedKeys(string $default): array
    {
        $files = array_flip($this->files($default));
        $catalogs = [];
        $findings = [];

        foreach ($this->usage?->all() ?? [] as $used) {
            [$file, $item] = explode('.', $used, 2);

            if (! isset($files[$file])) {
                continue;
            }

            $catalogs[$file] ??= $this->load($default, $file);

            if (! Arr::has($catalogs[$file], $item)) {
                $findings[] = LangFinding::error("The code asks for {$used}, which lang/{$default}/{$file}.php does not define.");
            }
        }

        return $findings;
    }

    /**
     * @return list<string> the names of the HTML tags of a text, sorted
     */
    private function tags(string $text): array
    {
        preg_match_all('/<\/?[a-z][a-z0-9]*(?=[\s>\/])/i', $text, $matches);
        $found = $matches[0];
        sort($found);

        return $found;
    }

    /**
     * @return list<string> file names without extension
     */
    private function files(string $code): array
    {
        $files = [];

        foreach (glob($this->langPath."/{$code}/*.php") ?: [] as $path) {
            $files[] = basename($path, '.php');
        }

        sort($files);

        return $files;
    }

    /**
     * @return array<string, mixed>
     */
    private function load(string $code, string $file): array
    {
        $data = require $this->langPath."/{$code}/{$file}.php";

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function flatten(array $data): array
    {
        $flat = [];

        foreach (Arr::dot($data) as $key => $value) {
            if (is_scalar($value)) {
                $flat[(string) $key] = (string) $value;
            }
        }

        return $flat;
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[A-Za-z_]+/', $text, $matches);
        $found = array_values(array_unique($matches[0]));
        sort($found);

        return $found;
    }
}
