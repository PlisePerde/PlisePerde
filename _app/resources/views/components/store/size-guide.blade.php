@props(['limits' => [], 'name' => 'size-guide', 'id' => null])

@php
    // The dialog, its events and its heading ids take the id; two guides on one page need two ids.
    $name = $id ?? $name;
    $columns = ['dimension' => __('commerce.size_guide.dimension'), 'minimum' => __('commerce.size_guide.minimum'), 'maximum' => __('commerce.size_guide.maximum')];
    $drawing = 'h-28 w-full border border-border bg-surface stroke-text-body text-text-body';
@endphp

{{-- The measuring guide in a dialog (the wizard keeps its own per-choice help in measure-help): how to take width and height, the two mounts and the limits. --}}
<div {{ $attributes->class('inline-flex min-w-0') }} data-size-guide>
    <x-store.button variant="link" class="min-w-0 text-start" aria-haspopup="dialog" x-data x-on:click="$dispatch('open-{{ $name }}', { trigger: $el })">
        <x-store.icon name="arrows-pointing-out" size="sm" />{{ __('commerce.size_guide.open') }}
    </x-store.button>
    <x-store.modal :name="$name" :title="__('commerce.size_guide.heading')" size="lg">
        <div class="flex min-w-0 flex-col gap-group">
            <p class="type-body">{{ __('commerce.size_guide.intro') }}</p>
            <section class="grid gap-stack sm:grid-cols-2" aria-labelledby="{{ $name }}-measure">
                <h3 id="{{ $name }}-measure" class="sr-only">{{ __('commerce.size_guide.heading') }}</h3>
                <div class="flex min-w-0 flex-col gap-title-desc">
                    <svg role="img" aria-label="{{ __('commerce.size_guide.diagram_width') }}" viewBox="0 0 160 100" class="{{ $drawing }}" fill="none" stroke-width="2">
                        <rect x="30" y="14" width="100" height="60" />
                        <path d="M30 88H130M30 82V94M130 82V94" />
                    </svg>
                    <h4 class="type-card-title">{{ __('commerce.size_guide.width_heading') }}</h4>
                    <p class="type-body">{{ __('commerce.size_guide.width_text') }}</p>
                </div>
                <div class="flex min-w-0 flex-col gap-title-desc">
                    <svg role="img" aria-label="{{ __('commerce.size_guide.diagram_height') }}" viewBox="0 0 160 100" class="{{ $drawing }}" fill="none" stroke-width="2">
                        <rect x="30" y="14" width="100" height="60" />
                        <path d="M144 14V74M138 14H150M138 74H150" />
                    </svg>
                    <h4 class="type-card-title">{{ __('commerce.size_guide.height_heading') }}</h4>
                    <p class="type-body">{{ __('commerce.size_guide.height_text') }}</p>
                </div>
            </section>
            <section class="flex min-w-0 flex-col gap-title-desc" aria-labelledby="{{ $name }}-mount">
                <h3 id="{{ $name }}-mount" class="type-section-title">{{ __('commerce.size_guide.mount_heading') }}</h3>
                <div class="grid gap-stack sm:grid-cols-2">
                    <div class="flex min-w-0 flex-col gap-title-desc-tight border border-border p-card-compact">
                        <h4 class="type-card-title">{{ __('commerce.size_guide.inside_heading') }}</h4>
                        <p class="type-body">{{ __('commerce.size_guide.inside_text') }}</p>
                    </div>
                    <div class="flex min-w-0 flex-col gap-title-desc-tight border border-border p-card-compact">
                        <h4 class="type-card-title">{{ __('commerce.size_guide.outside_heading') }}</h4>
                        <p class="type-body">{{ __('commerce.size_guide.outside_text') }}</p>
                    </div>
                </div>
            </section>
            @if ($limits !== [])
                <section class="flex min-w-0 flex-col gap-title-desc" aria-labelledby="{{ $name }}-limits">
                    <h3 id="{{ $name }}-limits" class="type-section-title">{{ __('commerce.size_guide.limits_heading') }}</h3>
                    <x-store.data-table :caption="__('commerce.size_guide.limits_heading')" :columns="$columns" :rows="$limits" :numeric="['minimum', 'maximum']" />
                </section>
            @endif
            {{ $slot }}
        </div>
    </x-store.modal>
</div>
