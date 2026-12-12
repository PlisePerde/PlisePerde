@props(['tag' => 'div'])

@php
    $element = in_array($tag, ['div', 'section', 'article'], true) ? $tag : 'div';
    // A table of the editor's text is as wide as its columns: it scrolls sideways inside its own box, never the page (the data table component does the same).
    $html = preg_replace_callback('~<table\b.*?</table>~is', static function (array $match): string {
        $caption = preg_match('~<caption[^>]*>(.*?)</caption>~is', $match[0], $found) === 1 ? trim(strip_tags($found[1])) : '';

        return '<div class="overflow-x-auto" tabindex="0" role="group" aria-label="'.e($caption !== '' ? $caption : __('store.rich_text_table')).'">'.$match[0].'</div>';
    }, (string) $slot) ?? (string) $slot;
@endphp

{{-- The one reading column for editor-authored text (spec 064): prose type, paragraph and heading spacing and the reading width. --}}
@if (! $slot->isEmpty())
    <{{ $element }} {{ $attributes->class('rich-text') }} data-prose>{{ new \Illuminate\Support\HtmlString($html) }}</{{ $element }}>
@endif
