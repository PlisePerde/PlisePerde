<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\Redirect;
use App\Models\Slug;
use App\Services\Routing\RedirectManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Addresses that older links and the live site still use but that are not pages here, each with the page that takes the visitor.
 * `/plise-perde/` is not a category (the categories are the types such as `/duz-plise-perde/`), so it answers 301 to the home page.
 * The pairs are in `database/seeders/data/old-address-redirects.json` (spec 111; the owner approved them on 19.12.2026).
 * An address an editor already redirected is left alone, and so is one that is a real page here (the demo catalog has a category
 * with that slug); the seeder can be repeated.
 */
final class OldAddressRedirectsSeeder extends Seeder
{
    public function run(RedirectManager $redirects): void
    {
        /** @var array<string, string> $addresses source path => target path */
        $addresses = json_decode((string) file_get_contents(database_path('seeders/data/old-address-redirects.json')), true, 512, JSON_THROW_ON_ERROR);
        $known = Redirect::query()->whereIn('source_path', array_keys($addresses))->pluck('source_path')->flip();

        foreach ($addresses as $source => $target) {
            if (! $known->has($source) && ! $this->isPage($source)) {
                $redirects->create($source, $target, 'manual');
            }
        }
    }

    private function isPage(string $path): bool
    {
        $segments = explode('/', trim($path, '/'));
        $slug = (string) array_pop($segments);

        // Content sits at the root or behind one language code; "/de/de/…" and "/hizmet-bolgeleri/almanya/…" never were pages here.
        if (count($segments) > 1) {
            return false;
        }

        // "/de/…" is a page only when the German page has that slug; a path without a prefix is taken in any language.
        return Slug::query()->where('slug', $slug)->when($segments !== [], static fn (Builder $query): Builder => $query->where('locale', $segments[0]))->exists();
    }
}
