<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Security\RateLimitBounds;
use App\Settings\SecuritySettings;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;

/**
 * `security.rate_limits`: limiter name => {max, decay_seconds}; the limiter names are fixed by the stored value.
 */
final readonly class RateLimitsField implements StructuredField
{
    public function __construct(private SecuritySettings $security) {}

    public function component(string $key, string $label): Fieldset
    {
        $limiters = array_map(static function (string $name) use ($key): Fieldset {
            $bounds = RateLimitBounds::of($name);

            return Fieldset::make((string) __('settings_form.rate_limits.'.$name))->contained(false)->columns(2)->schema([
                TextInput::make($key.'.'.$name.'.max')->label(__('settings_form.rate_limits.max'))->integer()->required()->minValue(1)->maxValue($bounds['max'])
                    ->helperText((string) __('settings_security.limit_ceiling', ['max' => $bounds['max']])),
                TextInput::make($key.'.'.$name.'.decay_seconds')->label(__('settings_form.rate_limits.decay_seconds'))->integer()->required()->minValue($bounds['min_decay_seconds'])->maxValue($bounds['max_decay_seconds'])
                    ->helperText((string) __('settings_security.window_range', ['min' => $bounds['min_decay_seconds'], 'max' => $bounds['max_decay_seconds']])),
            ]);
        }, array_map(strval(...), array_keys($this->security->rate_limits)));

        return Fieldset::make($label)->contained(false)->columnSpanFull()->columns(['default' => 1, 'lg' => 2])->schema($limiters);
    }

    public function toState(array $value): array
    {
        return $value;
    }

    public function fromState(array $state, array $stored): array
    {
        $limits = $stored;

        foreach ($state as $name => $limit) {
            if (is_array($limit) && isset($limit['max'], $limit['decay_seconds'])) {
                $limits[$name] = ['max' => (int) $limit['max'], 'decay_seconds' => (int) $limit['decay_seconds']];
            }
        }

        return $limits;
    }
}
