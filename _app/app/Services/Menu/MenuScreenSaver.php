<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Enums\MenuLocation;
use App\Exceptions\Menu\MenuException;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Saves the places of one language that the menu screen changed, all or none (spec 068).
 */
final readonly class MenuScreenSaver
{
    public function __construct(private MenuEditor $editor) {}

    /**
     * @param  array<string, list<mixed>>  $changed  place => rows
     * @param  array<string, string>  $seen  place => stored tree the editor opened; empty without a stored menu
     *
     * @throws MenuException the place that failed is named by `$failed`
     */
    public function save(string $locale, array $changed, array $seen, User $actor, ?MenuLocation &$failed = null): void
    {
        DB::transaction(function () use ($locale, $changed, $seen, $actor, &$failed): void {
            foreach ($changed as $place => $items) {
                $failed = MenuLocation::from($place);
                $menu = Menu::query()->where('location_key', $place)->where('locale', $locale)->first();
                Gate::forUser($actor)->authorize($menu instanceof Menu ? 'update' : 'create', $menu ?? Menu::class);
                $this->editor->save($failed, $locale, $items, $actor, $menu, ($seen[$place] ?? '') === '' ? null : $seen[$place]);
            }
        });
    }
}
