<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\Redirect;
use App\Models\Slug;
use App\Services\Routing\RedirectManager;
use Illuminate\Database\Seeder;

/**
 * Addresses that older links and the live site still use but that are not pages here, each with the page that takes the visitor.
 * `/plise-perde/` is not a category (the categories are the types such as `/duz-plise-perde/`), so it answers 301 to the home page.
 * An address an editor already redirected is left alone, and so is one that is a real page here (the demo catalog has a category
 * with that slug); the seeder can be repeated.
 */
final class OldAddressRedirectsSeeder extends Seeder
{
    /** @var array<string, string> source path => target path */
    private const array REDIRECTS = ['/plise-perde/' => '/'];

    public function run(RedirectManager $redirects): void
    {
        foreach (self::REDIRECTS as $source => $target) {
            if (! Redirect::query()->where('source_path', $source)->exists() && ! $this->isPage($source)) {
                $redirects->create($source, $target, 'manual');
            }
        }
    }

    private function isPage(string $path): bool
    {
        return Slug::query()->where('slug', trim($path, '/'))->exists();
    }
}
