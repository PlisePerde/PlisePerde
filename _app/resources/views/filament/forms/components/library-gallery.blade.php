@php
    $items = $getItems();
    $pickAction = $getAction('pickFromLibrary');
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle(@js($getStatePath()), true),
            move(id, step) {
                const list = this.state.map(Number)
                const at = list.indexOf(id)
                const to = at + step
                if (at < 0 || to < 0 || to >= list.length) { return }
                list.splice(to, 0, list.splice(at, 1)[0])
                this.state = list
            },
            remove(id) {
                this.state = this.state.map(Number).filter(function (other) { return other !== id })
            },
        }"
        class="flex flex-col gap-3"
        data-library-gallery
    >
        @if ($items === [])
            <p class="text-sm text-gray-500 dark:text-gray-400" data-library-gallery-empty>{{ __('media_library.gallery.empty') }}</p>
        @else
            <ul role="list" class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
                @foreach ($items as $index => $item)
                    <li wire:key="{{ $getStatePath() }}-{{ $item['id'] }}" class="flex flex-col gap-1 rounded-lg border border-gray-200 p-2 dark:border-white/10" data-gallery-item="{{ $item['id'] }}">
                        <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" loading="lazy" class="aspect-square w-full rounded object-cover">
                        <span class="truncate text-xs">{{ $index + 1 }}. {{ $item['name'] }}@if ($item['fresh']) <strong>· {{ __('media_library.gallery.new') }}</strong>@endif</span>
                        <span class="flex items-center justify-between gap-1">
                            <button type="button" class="px-2 py-1 text-sm" aria-label="{{ __('media_library.gallery.earlier') }}" x-on:click="move({{ $item['id'] }}, -1)" @disabled($index === 0)>←</button>
                            <button type="button" class="px-2 py-1 text-sm" aria-label="{{ __('media_library.gallery.later') }}" x-on:click="move({{ $item['id'] }}, 1)" @disabled($index === count($items) - 1)>→</button>
                            <button type="button" class="px-2 py-1 text-sm text-danger-600" x-on:click="remove({{ $item['id'] }})" data-gallery-remove>{{ __('media_library.gallery.remove') }}</button>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($pickAction)
            <div>{{ $pickAction }}</div>
        @endif
    </div>
</x-dynamic-component>
