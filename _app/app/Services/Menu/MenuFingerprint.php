<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Enums\MenuLinkKind;

/**
 * The meaning of a list of menu rows, whatever else the form carries along: used to tell whether an editor changed a menu.
 */
final class MenuFingerprint
{
    /**
     * @param  array<array-key, mixed>  $items
     */
    public function of(array $items): string
    {
        return hash('sha256', (string) json_encode($this->rows($items)));
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return list<array<int, mixed>>
     */
    private function rows(array $items): array
    {
        return array_values(array_map(function (mixed $item): array {
            $item = (array) $item;
            $kind = MenuLinkKind::tryFrom((string) ($item['link_kind'] ?? ''));

            return [
                trim((string) ($item['label'] ?? '')), $kind?->value, $kind === null ? '' : (string) ($item[$kind->column()] ?? ''),
                (string) ($item['icon_key'] ?? ''), (bool) ($item['opens_new_tab'] ?? false), (string) ($item['picture_media_id'] ?? ''),
                (bool) ($item['is_wide'] ?? false), $this->rows((array) ($item['children'] ?? [])),
            ];
        }, $items));
    }
}
