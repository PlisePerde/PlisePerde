<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;

/**
 * An encrypted credential set with known keys, one box per key. Nothing stored is ever put into the form (SET-03): a blank box
 * keeps the stored value, and the "clear" switch removes the whole set.
 */
abstract class FixedCredentialsField implements StructuredField
{
    public const string CLEAR = 'clear_stored';

    private const int VALUE_MAX_LENGTH = 500;

    /**
     * Credential keys in display order.
     *
     * @return list<string>
     */
    abstract protected function keys(): array;

    /** The lang group of the labels under `settings_form.credentials`. */
    abstract protected function labels(): string;

    /**
     * Keys with a fixed set of allowed values.
     *
     * @return array<string, list<string>>
     */
    protected function choices(): array
    {
        return [];
    }

    /**
     * Keys whose value is hidden while typed.
     *
     * @return list<string>
     */
    protected function secrets(): array
    {
        return ['password'];
    }

    public function component(string $key, string $label): Component
    {
        $inputs = array_map(fn (string $name): Select|TextInput => $this->input($key.'.'.$name, $name), $this->keys());

        return Fieldset::make($label)->contained(false)->columnSpanFull()->columns(['default' => 1, 'lg' => 2])->schema([
            ...$inputs,
            Toggle::make($key.'.'.self::CLEAR)->label(__('settings_form.credentials.clear')),
        ]);
    }

    public function toState(array $value): array
    {
        return [];
    }

    public function fromState(array $state, array $stored): array
    {
        if (filter_var($state[self::CLEAR] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return [];
        }

        $merged = $stored;

        foreach ($this->keys() as $name) {
            $value = trim((string) ($state[$name] ?? ''));

            if ($value !== '') {
                $merged[$name] = $value;
            }
        }

        return $merged;
    }

    private function input(string $path, string $name): Select|TextInput
    {
        $label = (string) __('settings_form.credentials.'.$this->labels().'.'.$name);
        $options = $this->choices()[$name] ?? null;

        if ($options !== null) {
            return Select::make($path)->label($label)->options(array_combine($options, array_map(static fn (string $option): string => (string) __('settings_form.credentials.choices.'.$option), $options)))->placeholder(__('settings_form.credentials.keep'));
        }

        $input = TextInput::make($path)->label($label)->maxLength(self::VALUE_MAX_LENGTH)->placeholder(__('settings_form.credentials.keep'))->autocomplete('new-password');

        return in_array($name, $this->secrets(), true) ? $input->password()->revealable() : $input;
    }
}
