<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;

/**
 * The file loader with the shop's replacements on top (ADR-0334). Only the groups of `text_overrides.groups` and `mail_groups` (not their protected keys) and only keys
 * the files already have can be replaced, so a stored row can never invent a text.
 */
final readonly class OverridingTranslationLoader implements Loader
{
    public function __construct(private Loader $files) {}

    /**
     * @param  string  $locale
     * @param  string  $group
     * @param  string|null  $namespace
     * @return array<array-key, mixed>
     */
    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        if (($namespace !== null && $namespace !== '*') || ! app(TextGroups::class)->covers($group)) {
            return $lines;
        }

        $prefix = $group.'.';

        foreach (app(OverriddenTexts::class)->of($locale) as $key => $value) {
            if (str_starts_with($key, $prefix) && ! app(TextGroups::class)->isProtected($key) && is_string(Arr::get($lines, substr($key, strlen($prefix))))) {
                Arr::set($lines, substr($key, strlen($prefix)), $value);
            }
        }

        return $lines;
    }

    /**
     * @param  string  $namespace
     * @param  string  $hint
     */
    public function addNamespace($namespace, $hint): void
    {
        $this->files->addNamespace($namespace, $hint);
    }

    /**
     * @param  string  $path
     */
    public function addJsonPath($path): void
    {
        $this->files->addJsonPath($path);
    }

    /**
     * @return array<string, string>
     */
    public function namespaces()
    {
        return $this->files->namespaces();
    }

    /**
     * Other parts of the framework add language paths to the file loader.
     *
     * @param  string  $path
     */
    public function addPath($path): void
    {
        if (method_exists($this->files, 'addPath')) {
            $this->files->addPath($path);
        }
    }
}
