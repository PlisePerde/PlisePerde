@props(['needs', 'label'])

{{-- The index of a choice (spec 094): one card for each need, in a tab list. It stands inside a storeTabs scope (x-data="storeTabs(initial, ids)"), which holds the picked need and the arrow-key moves; the answers follow as tab panels. The picked card is filled with the inverse surface (DS-45b). On a phone the cards run in a snapping strip, with the next card half in view; from lg they stack as an index. A need is ['id', 'icon', 'title', 'text', 'popular']. --}}
<div role="tablist" aria-label="{{ $label }}" x-cloak {{ $attributes->class('flex snap-x snap-mandatory gap-(--spacing-grid-gap) overflow-x-auto md:grid md:snap-none md:grid-cols-3 md:overflow-visible lg:grid-cols-1') }} x-on:keydown.right.prevent="step(1)" x-on:keydown.left.prevent="step(-1)" x-on:keydown.down.prevent="step(1)" x-on:keydown.up.prevent="step(-1)" x-on:keydown.home.prevent="go(0)" x-on:keydown.end.prevent="go(ids.length - 1)">
    @foreach ($needs as $need)
        <button type="button" role="tab" data-finder-need="{{ $loop->iteration }}" id="tab-{{ $need['id'] }}" x-ref="{{ $need['id'] }}" aria-controls="panel-{{ $need['id'] }}" x-bind:aria-selected="active === @js($need['id'])" x-bind:tabindex="active === @js($need['id']) ? 0 : -1" x-on:click="active = @js($need['id'])" class="tap group/need relative flex w-44 shrink-0 snap-start flex-col items-start gap-card-compact border border-border-subtle bg-surface p-card text-start text-text-strong hover:border-border-emphasis active:bg-surface-sunken aria-selected:border-surface-inverse aria-selected:bg-surface-inverse aria-selected:text-text-inverse before:absolute before:inset-y-0 before:inset-s-0 before:w-1 before:origin-top before:scale-y-0 before:bg-action-primary aria-selected:before:scale-y-100 before:motion-safe:transition-transform before:motion-safe:duration-(--duration-base) motion-safe:transition-colors motion-safe:duration-(--duration-base) focus-visible:focus-ring-inset md:w-auto lg:flex-row lg:items-center">
            <span aria-hidden="true" class="absolute inset-e-3 top-2 type-data tabular-nums opacity-50 group-aria-selected/need:text-text-inverse">{{ sprintf('%02d', $loop->iteration) }}</span>
            <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center border border-current/20 motion-safe:transition-colors motion-safe:duration-(--duration-base) group-hover/need:border-action-primary">
                <x-store.icon :name="$need['icon']" size="md" class="text-action-primary" />
            </span>
            <span class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                <span class="type-card-title break-words group-aria-selected/need:text-text-inverse">{{ $need['title'] }}</span>
                @if ($need['text'] !== null)
                    <span class="type-caption break-words max-lg:sr-only group-aria-selected/need:text-text-inverse/75">{{ $need['text'] }}</span>
                @endif
                @if ($need['popular'])
                    <span class="type-eyebrow flex items-center gap-2 group-aria-selected/need:text-text-inverse"><span aria-hidden="true" class="size-2 bg-action-primary"></span>{{ __('store.home.finder_popular') }}</span>
                @endif
            </span>
            <x-store.icon name="arrow-right" size="sm" class="hidden shrink-0 opacity-0 group-hover/need:opacity-50 group-aria-selected/need:opacity-100 motion-safe:transition-opacity lg:block" />
        </button>
    @endforeach
</div>
