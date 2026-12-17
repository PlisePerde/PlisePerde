<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Localization\Locales;
use App\Services\Settings\SeoTemplateRules;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * `seo.page_type_title_templates`: page type => one template for every language, or a template per language.
 * The form always edits one template per active language; a template that was one text for every language is shown in each language.
 */
final readonly class PageTypeTemplatesField implements StructuredField
{
    public function __construct(private Locales $locales) {}

    public function component(string $key, string $label): Repeater
    {
        $templates = $this->locales->active()->map(static fn ($locale): TextInput => TextInput::make('templates.'.$locale->code)->label((string) $locale->name)
            ->rule(static fn (Get $get): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                if (! SeoTemplateRules::acceptsPageTypes([(string) $get('page_type') => [(string) $value]])) {
                    $fail((string) __('settings_rules.title_template', ['variables' => implode(', ', config()->array('seo.title_variables'))]));
                }
            }))->all();

        return Repeater::make($key)->label($label)->columnSpanFull()->addActionLabel(__('settings_form.page_type.add'))->schema([
            Select::make('page_type')->label(__('settings_form.page_type.page_type'))->required()->distinct()->native(false)
                ->options(static fn (): array => array_combine($types = array_values(array_map(strval(...), config()->array('seo.title_page_types'))), array_map(static fn (string $type): string => (string) __('settings_form.page_type.types.'.$type), $types))),
            Fieldset::make(__('settings_form.page_type.templates'))->contained(false)->schema($templates),
        ]);
    }

    public function toState(array $value): array
    {
        $rows = [];

        foreach ($value as $pageType => $template) {
            $perLanguage = is_array($template) ? $template : array_fill_keys($this->locales->codes(), (string) $template);
            $rows[] = ['page_type' => (string) $pageType, 'templates' => $perLanguage];
        }

        return $rows;
    }

    public function fromState(array $state, array $stored): array
    {
        $templates = [];

        foreach (array_filter($state, is_array(...)) as $row) {
            $pageType = trim((string) ($row['page_type'] ?? ''));
            $perLanguage = array_filter(array_map(static fn (mixed $text): string => trim((string) $text), (array) ($row['templates'] ?? [])), static fn (string $text): bool => $text !== '');

            if ($pageType !== '' && $perLanguage !== []) {
                $templates[$pageType] = $perLanguage;
            }
        }

        return $templates;
    }
}
