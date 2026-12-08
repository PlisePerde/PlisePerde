<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Seo\SeoSettingsPreview;
use App\Services\Settings\SettingsArrayFields;
use App\Settings\SeoSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;

final class SeoSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'seo-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    /**
     * @return array<Action|ActionGroup>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        $outputs = array_map(static fn (string $route, string $file): Action => Action::make('open_'.str_replace('.', '_', $route))->label($file)->url(static fn (): string => route($route))->openUrlInNewTab(), ['sitemap', 'robots', 'llms'], ['sitemap.xml', 'robots.txt', 'llms.txt']);

        return [
            ...parent::getHeaderActions(),
            Action::make('previewResult')->label(__('order_ops.seo_preview.action'))->color('gray')->modalSubmitAction(false)
                ->modalHeading(__('order_ops.seo_preview.action'))->modalDescription(fn (): string => $this->previewText()),
            ActionGroup::make($outputs)->label(__('order_ops.seo_preview.outputs'))->button()->color('gray'),
        ];
    }

    private function previewText(): string
    {
        $fields = app(SettingsArrayFields::class);
        $typed = static fn (mixed $state): array => is_array($state) ? $state : [];
        $state = $typed($this->data[self::group()] ?? null);
        $preview = app(SeoSettingsPreview::class)->forProduct(
            $typed($state['title_template'] ?? null),
            $fields->fromState('seo.page_type_title_templates', $state['page_type_title_templates'] ?? null, app(SeoSettings::class)->page_type_title_templates),
            $typed($state['default_meta_description'] ?? null),
        );

        return $preview === null ? (string) __('order_ops.seo_preview.no_product') : (string) __('order_ops.seo_preview.text', $preview);
    }

    protected static function group(): string
    {
        return 'seo';
    }

    /**
     * The address search engines fall back to has to be one they may index (CV-03).
     */
    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        if (array_intersect(['x_default_locale', 'indexable_locales'], $changed) === []) {
            return null;
        }

        $stored = app(SeoSettings::class);
        $fallback = (string) ($submitted['x_default_locale'] ?? $stored->x_default_locale);

        return in_array($fallback, (array) ($submitted['indexable_locales'] ?? $stored->indexable_locales), true) ? null : (string) __('settings_rules.x_default_not_indexable');
    }
}
