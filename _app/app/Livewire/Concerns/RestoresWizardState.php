<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\ProductType;
use App\Models\OptionGroup;
use App\Services\Localization\Locales;

/**
 * Starts the wizard from the address, the edited cart line and the saved choices; the component declares the state these methods fill.
 */
trait RestoresWizardState
{
    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $this->warmRate();
        [$this->widthMm, $this->widthInput] = $this->lengthFromAddress($this->widthQuery);
        [$this->heightMm, $this->heightInput] = $this->lengthFromAddress($this->heightQuery);
        $this->madeToMeasure = $this->product->type === ProductType::MadeToMeasure;
        $requested = $this->choices;
        $this->choices = $this->choicesFromAddress($requested);
        $this->droppedChoices = $this->droppedChoiceNotices($requested);
        $this->preselectStandardChoices();
        $this->quantity = min($this->maxQuantity, max(1, $this->quantity));
        $this->serviceKinds = array_values(array_intersect($this->serviceKinds, config()->array('wizard.service_kinds')));
        $this->prefillServiceAddress();
        $this->prefillNotifyEmail();
        $this->prepareEdit();
    }

    /**
     * An address value is untrusted (SHB-23): whole millimetres fill the field in centimetres; anything else stays in the field,
     * where it is marked as a wrong length.
     *
     * @return array{int|null, string}
     */
    private function lengthFromAddress(string $value): array
    {
        if ($value === '') {
            return [null, ''];
        }

        return ctype_digit($value) && strlen($value) <= self::MAX_LENGTH_DIGITS && (int) $value > 0
            ? [(int) $value, $this->centimetreText((int) $value)]
            : [null, $value];
    }

    /**
     * @param  array<array-key, mixed>  $requested
     * @return array<string, string>
     */
    private function droppedChoiceNotices(array $requested): array
    {
        $notices = [];
        // Asked of the address itself: a group's default may already stand in for the value that is gone.
        $offered = $this->knownChoices($requested);

        foreach ($this->groups as $step) {
            $code = $step['group']->code_key;

            if (isset($requested[$code]) && ! isset($offered[$code])) {
                $notices[$code] = (string) __($code === OptionGroup::FABRIC_CODE ? 'wizard.fabric_gone' : 'wizard.choice_gone');
            }
        }

        return $notices;
    }

    /**
     * The choices live in the address in the visitor's language: lengths in millimetres, e.g. `?en=1200&boy=1800` (SHB-21).
     * Names per language come from config/wizard.php; amounts and ids never appear in the address.
     *
     * @return array<string, array{as: string, except: mixed, history: bool}>
     */
    protected function queryString(): array
    {
        $names = config()->array('wizard.query')[app()->getLocale()] ?? config()->array('wizard.query')[app(Locales::class)->default()->code];

        // A choice inside a step only replaces the history entry; only a step change adds one (SHB-25). A `queryString()` entry
        // pushes history unless told otherwise.
        return array_map(static fn (array $entry): array => $entry + ['history' => false], [
            'widthQuery' => ['as' => $names['width'], 'except' => ''],
            'heightQuery' => ['as' => $names['height'], 'except' => ''],
            'choices' => ['as' => $names['choices'], 'except' => []],
            'variantKey' => ['as' => $names['variant'], 'except' => ''],
            'quantity' => ['as' => $names['quantity'], 'except' => 1],
            'serviceKinds' => ['as' => $names['services'], 'except' => []],
            'editLine' => ['as' => $names['edit'], 'except' => ''],
        ]);
    }
}
