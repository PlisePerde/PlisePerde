<?php

declare(strict_types=1);

namespace App\Services\Store;

use Symfony\Component\Finder\Finder;

/**
 * The Heroicons the storefront actually draws, found in the views and the PHP that feeds them, for the styleguide's icon sheet.
 */
final class StoreIconInventory
{
    /**
     * @return list<string>
     */
    public function names(): array
    {
        $names = [];
        $finder = (new Finder)->files()->in([resource_path('views'), app_path()])->name('*.php');

        foreach ($finder as $file) {
            $source = $file->getContents();

            if (preg_match_all('/x-store\.icon\s[^>]*?name="([a-z0-9-]+)"|\'icon\'\s*=>\s*\'([a-z0-9-]+)\'|\sicon="([a-z0-9-]+)"/', $source, $matches, PREG_SET_ORDER) < 1) {
                continue;
            }

            foreach ($matches as $match) {
                $name = ($match[3] ?? '') !== '' ? $match[3] : (($match[2] ?? '') !== '' ? $match[2] : ($match[1] ?? ''));

                if ($name !== '' && $this->exists($name)) {
                    $names[$name] = true;
                }
            }
        }

        ksort($names);

        return array_keys($names);
    }

    /**
     * @return list<string> Livewire storefront components, by name
     */
    public function livewireComponents(): array
    {
        $names = [];

        foreach ((new Finder)->files()->in(resource_path('views/livewire/store'))->name('*.blade.php') as $file) {
            $names[] = $file->getBasename('.blade.php');
        }

        sort($names);

        return $names;
    }

    private function exists(string $name): bool
    {
        return is_file(base_path('vendor/blade-ui-kit/blade-heroicons/resources/svg/o-'.$name.'.svg'));
    }
}
