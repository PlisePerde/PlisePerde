<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Localization\TranslationWriter;
use Illuminate\Support\Facades\DB;

/**
 * Creates and changes an option of a group together with its translations, in one transaction.
 */
final readonly class OptionWriter
{
    private const array TRANSLATED = ['name', 'description', 'lot_note', 'composition', 'care_text', 'measuring_text', 'clearance_label', 'tooltip'];

    public function __construct(private TranslationWriter $translations) {}

    /**
     * @param  array<string, mixed>  $data  option columns
     * @param  array<string, mixed>  $translations  per language
     */
    public function create(OptionGroup $group, array $data, array $translations): Option
    {
        return DB::transaction(function () use ($group, $data, $translations): Option {
            $option = new Option($data);
            $option->setAttribute('option_group_id', $group->getKey());
            $option->save();
            $this->translations->write($option, $translations, self::TRANSLATED);

            return $option;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $translations
     */
    public function update(Option $option, array $data, array $translations): void
    {
        DB::transaction(function () use ($option, $data, $translations): void {
            $option->update($data);
            $this->translations->write($option, $translations, self::TRANSLATED);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function translationsOf(Option $option): array
    {
        return $this->translations->read($option, self::TRANSLATED);
    }
}
