<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Resources\Resource;

/**
 * The permissions the role screen offers as tick boxes, with the labels staff read. A role also holds permissions the screen
 * never lists (a page's `ViewAny`, a dashboard widget's `ViewAny`, `View:Document`); saving the form must keep those untouched, or
 * every save silently strips access the editor never saw (TD-176).
 */
final class RoleFormPermissions
{
    /**
     * @return array<string, string> permission name => the label shown on the screen
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (FilamentShield::getResources() ?? [] as $entity) {
            $resource = $entity['resourceFqcn'];
            $subject = is_subclass_of($resource, Resource::class) ? $resource::getModelLabel() : (string) $entity['model'];

            foreach ($entity['permissions'] as $permission) {
                $labels[(string) $permission['key']] = $subject.': '.$permission['label'];
            }
        }

        foreach ([RoleResource::getPageOptions(), RoleResource::getWidgetOptions(), FilamentShield::getCustomPermissions(true) ?? []] as $options) {
            foreach ($options as $name => $label) {
                $labels[(string) $name] = (string) $label;
            }
        }

        return $labels;
    }

    /**
     * Of the permissions a role holds now, the ones the screen does not offer.
     *
     * @param  list<string>  $held
     * @return list<string>
     */
    public static function hiddenAmong(array $held): array
    {
        return array_values(array_diff($held, array_keys(self::labels())));
    }

    /**
     * The permission names ticked in a form state: only the tick-box lists (arrays), never the role's own fields.
     *
     * @param  array<string, mixed>  $state
     * @return list<string>
     */
    public static function ticked(array $state): array
    {
        $names = [];

        foreach ($state as $key => $value) {
            if (is_array($value) && ! in_array($key, ['name', 'guard_name'], true)) {
                array_push($names, ...array_map(strval(...), array_values(array_filter($value, is_scalar(...)))));
            }
        }

        return array_values(array_unique($names));
    }
}
