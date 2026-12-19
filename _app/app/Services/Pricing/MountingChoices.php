<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use Illuminate\Support\Facades\DB;

/**
 * The active values of the mounting option group, keyed by value key: the choices of a setting that names a mounting (ADR-0840).
 */
final readonly class MountingChoices
{
    /** The code key of the option group that holds the mountings. */
    public const string GROUP = 'mounting';

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        /** @var array<string, string> */
        return DB::table('options')
            ->join('option_groups', 'option_groups.id', '=', 'options.option_group_id')
            ->join('option_translations', static fn ($join) => $join->on('option_translations.option_id', '=', 'options.id')->where('option_translations.locale', config()->string('app.locale')))
            ->where('option_groups.code_key', self::GROUP)->where('options.is_active', true)
            ->orderBy('options.sort_order')
            ->pluck('option_translations.name', 'options.value_key')
            ->map(static fn (mixed $name): string => (string) $name)
            ->all();
    }
}
