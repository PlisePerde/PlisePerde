@if (filled($html))
<iframe class="h-48 w-full border" sandbox="" title="{{ __('notification_templates.version') }}" srcdoc="{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($html)->toHtml() }}"></iframe>
@endif
