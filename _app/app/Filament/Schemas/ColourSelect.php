<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Models\Colour;
use App\Services\Localization\Locales;
use Filament\Forms\Components\Select;

/**
 * The one colour picker of the product and fabric forms: the active colours in the shop's language, in the order chosen,
 * plus a switched-off colour the record already has so that saving does not drop it silently (admin-colour.md).
 */
final class ColourSelect
{
    private const int MOST = 10;

    public static function make(string $name = 'colour_ids'): Select
    {
        return Select::make($name)
            ->label(__('colours.fields.colours'))
            ->helperText(__('colours.fields.colours_hint'))
            ->multiple()
            ->reorderable()
            ->searchable()
            ->native(false)
            ->maxItems(self::MOST)
            ->options(static fn (Select $component): array => self::options(array_map(intval(...), (array) $component->getState())));
    }

    /**
     * @param  array<int|string, int>  $chosen
     * @return array<int, string> colour id => name
     */
    public static function options(array $chosen = []): array
    {
        $locale = app(Locales::class)->default()->code;

        return Colour::query()->with('translations')->where(static fn ($query) => $query->where('is_active', true)->orWhereIn('id', $chosen))
            ->orderBy('sort_order')->orderBy('id')->get()
            ->mapWithKeys(static fn (Colour $colour): array => [$colour->id => (string) ($colour->translated('name', $locale) ?? $colour->code_key)])->all();
    }
}
