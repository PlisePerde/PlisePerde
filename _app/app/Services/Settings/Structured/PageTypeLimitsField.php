<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Settings\SeoSettings;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Support\Str;

/**
 * A limit per page type (`seo.html_budget_kilobytes`, `seo.min_content_words`): one labelled number box per stored page type,
 * with its unit (CV-04).
 */
final readonly class PageTypeLimitsField implements StructuredField
{
    public function component(string $key, string $label): Fieldset
    {
        $property = Str::after($key, '.');
        $stored = (array) app(SeoSettings::class)->{$property};

        return Fieldset::make($label)->contained(false)->columnSpanFull()->columns(['default' => 1, 'lg' => 3])->schema(array_map(
            static fn (int|string $type): TextInput => TextInput::make($key.'.'.$type)->label((string) __('order_ops.page_types.'.$type))->integer()->minValue(0)->required()
                ->suffix((string) __('order_ops.page_type_units.'.$property)),
            array_keys($stored),
        ));
    }

    public function toState(array $value): array
    {
        return $value;
    }

    public function fromState(array $state, array $stored): array
    {
        $limits = [];

        foreach ($stored as $type => $current) {
            $limits[$type] = is_numeric($state[$type] ?? null) ? (int) $state[$type] : (int) $current;
        }

        return $limits;
    }
}
