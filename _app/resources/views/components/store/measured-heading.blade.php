@props(['title', 'id', 'intro' => null, 'level' => 2])

@php($rule = 'bg-text-strong/50')

{{-- A section heading drawn like a dimension on a technical drawing (DS-45d, the home gallery band): a height line left of the heading and, beside the sentence, a second one. The lines are decoration and hide below lg. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc lg:flex-row lg:items-center lg:justify-between lg:gap-x-section') }} data-measured-heading>
    <div class="flex min-w-0 items-center gap-3">
        <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
        <h{{ $level }} id="{{ $id }}" class="type-display min-w-0 text-balance break-words">{{ $title }}</h{{ $level }}>
    </div>
    @if (filled($intro))
        <div class="flex min-w-0 items-stretch gap-3 lg:max-w-xl lg:shrink-0">
            <p class="type-description min-w-0 max-w-prose text-text-muted lg:text-end">{{ $intro }}</p>
            <span aria-hidden="true" class="hidden w-8 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
        </div>
    @endif
</div>
