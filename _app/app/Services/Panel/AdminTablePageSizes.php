<?php

declare(strict_types=1);

namespace App\Services\Panel;

use App\Settings\GeneralSettings;

/**
 * The page size every table opens with and the sizes its "per page" menu offers (ADM-02, spec 077). The size is a panel setting;
 * until it can be read (a fresh install) the configured default applies.
 */
final readonly class AdminTablePageSizes
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @param  bool  $member  the member panel keeps the configured default; the setting is the admin panel's
     */
    public function default(bool $member = false): int
    {
        if ($member) {
            return config()->integer('panel_limits.tables.default_page_size');
        }

        $size = rescue(fn (): int => $this->general->admin_table_page_size, config()->integer('panel_limits.tables.default_page_size'), false);

        return max(1, $size);
    }

    /**
     * The common sizes and the chosen one in ascending order, then "all".
     *
     * @param  bool  $member  see default()
     * @return list<int|string>
     */
    public function options(bool $member = false): array
    {
        /** @var list<int> $sizes */
        $sizes = config()->array('panel_limits.tables.page_sizes');
        $sizes = array_values(array_unique([...$sizes, $this->default($member)]));
        sort($sizes);

        return [...$sizes, 'all'];
    }
}
