<?php

declare(strict_types=1);

namespace App\Services\Localization;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The translation keys written literally in the code (`__()`, `@lang()`, `trans_choice()`). Keys assembled at run time
 * (`__('store.status.'.$state)`) cannot be read this way and are left out.
 */
final class LangKeyUsage
{
    private const string CALL = '/(?<![\w>:])(__|trans_choice|@lang)\(\s*([\'"])([a-z0-9_]+(?:\.[A-Za-z0-9_\-]+)+)\2(\s*[.])?/';

    /** @var array{all: list<string>, choice: list<string>}|null */
    private ?array $keys = null;

    /**
     * @param  list<string>  $paths  directories holding PHP and Blade sources
     */
    public function __construct(private readonly array $paths) {}

    /**
     * @return list<string> every literal key
     */
    public function all(): array
    {
        return $this->scan()['all'];
    }

    /**
     * @return list<string> the keys counted with trans_choice()
     */
    public function counted(): array
    {
        return $this->scan()['choice'];
    }

    /**
     * @return array{all: list<string>, choice: list<string>}
     */
    private function scan(): array
    {
        if ($this->keys !== null) {
            return $this->keys;
        }

        $all = [];
        $choice = [];

        foreach ($this->paths as $path) {
            if (! is_dir($path)) {
                continue;
            }

            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                preg_match_all(self::CALL, (string) file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);

                foreach ($matches as $match) {
                    if (($match[4] ?? '') !== '') {
                        continue;
                    }

                    $all[$match[3]] = true;

                    if ($match[1] === 'trans_choice') {
                        $choice[$match[3]] = true;
                    }
                }
            }
        }

        ksort($all);
        ksort($choice);

        return $this->keys = ['all' => array_keys($all), 'choice' => array_keys($choice)];
    }
}
