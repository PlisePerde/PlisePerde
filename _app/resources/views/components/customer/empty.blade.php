@props(['text', 'href', 'label'])

<div class="flex flex-col items-start gap-3">
    <p>{{ $text }}</p>
    <a class="fi-btn fi-color-primary inline-flex items-center px-3 py-2 text-sm font-semibold underline" href="{{ $href }}">{{ $label }}</a>
</div>
