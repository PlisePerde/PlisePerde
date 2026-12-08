<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\OptionDisplayMode;
use App\Enums\OptionSelectionMode;
use App\Models\OptionGroup;
use Illuminate\Database\Seeder;

/**
 * The five global option groups of the pleated blind catalog (catalog.md §3); safe to run repeatedly.
 */
final class OptionGroupSeeder extends Seeder
{
    /**
     * @var array<string, array{display: OptionDisplayMode, names: array<string, string>}>
     */
    private const array GROUPS = [
        'fabric' => ['display' => OptionDisplayMode::Swatch, 'names' => ['tr' => 'Kumaş', 'en' => 'Fabric', 'de' => 'Stoff', 'fr' => 'Tissu', 'nl' => 'Stof']],
        'mechanism' => ['display' => OptionDisplayMode::List, 'names' => ['tr' => 'Mekanizma', 'en' => 'Mechanism', 'de' => 'Bedienung', 'fr' => 'Mécanisme', 'nl' => 'Bediening']],
        'remote' => ['display' => OptionDisplayMode::List, 'names' => ['tr' => 'Kumanda', 'en' => 'Remote control', 'de' => 'Fernbedienung', 'fr' => 'Télécommande', 'nl' => 'Afstandsbediening']],
        'mounting' => ['display' => OptionDisplayMode::List, 'names' => ['tr' => 'Montaj şekli', 'en' => 'Mounting type', 'de' => 'Montageart', 'fr' => 'Type de pose', 'nl' => 'Montagewijze']],
        'profile_colour' => ['display' => OptionDisplayMode::Swatch, 'names' => ['tr' => 'Profil rengi', 'en' => 'Profile color', 'de' => 'Profilfarbe', 'fr' => 'Couleur du profilé', 'nl' => 'Profielkleur']],
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::GROUPS as $code => $definition) {
            $group = OptionGroup::query()->firstOrCreate(['code_key' => $code], [
                'selection_mode' => OptionSelectionMode::Single,
                'display_mode' => $definition['display'],
                'sort_order' => ++$order,
                'is_active' => true,
            ]);

            foreach ($definition['names'] as $locale => $name) {
                if (! $group->hasTranslation($locale)) {
                    $group->setTranslation($locale, ['name' => $name]);
                }
            }
        }
    }
}
