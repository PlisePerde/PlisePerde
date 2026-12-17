<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;

/**
 * `services.appointment_slot_minutes`: one labelled box per appointment kind; an empty box uses the default shown in it (CW-02).
 */
final readonly class AppointmentMinutesField implements StructuredField
{
    private const int SHORTEST = 15;

    private const int LONGEST = 480;

    public function component(string $key, string $label): Fieldset
    {
        return Fieldset::make($label)->contained(false)->columnSpanFull()->columns(['default' => 1, 'lg' => 3])->schema(array_map(
            static fn (string $kind): TextInput => TextInput::make($key.'.'.$kind)->label((string) __('settings_form.appointment_kinds.'.$kind))->integer()->minValue(self::SHORTEST)->maxValue(self::LONGEST)
                ->placeholder((string) (config()->array('appointments.default_slot_minutes')[$kind] ?? config()->integer('appointments.fallback_slot_minutes'))),
            $this->kinds(),
        ));
    }

    public function toState(array $value): array
    {
        return array_intersect_key($value, array_flip($this->kinds()));
    }

    public function fromState(array $state, array $stored): array
    {
        $minutes = [];

        foreach ($this->kinds() as $kind) {
            if (is_numeric($state[$kind] ?? null) && (int) $state[$kind] > 0) {
                $minutes[$kind] = (int) $state[$kind];
            }
        }

        return $minutes;
    }

    /**
     * @return list<string>
     */
    private function kinds(): array
    {
        return array_values(array_map(strval(...), config()->array('appointments.kinds')));
    }
}
