@props(['name', 'address', 'latitude', 'longitude', 'hours' => [], 'phone' => null, 'level' => 2, 'id' => null])

@php
    $level = max(2, min(6, (int) $level));
    $tag = 'h'.$level;
    $subTag = 'h'.min(6, $level + 1);
    $headingId = $id ?? 'map-'.substr(md5($name.$address), 0, 8);
    $links = app(\App\Services\Store\Corporate\MapLinks::class)->for((string) $latitude, (string) $longitude, $name);
    $providers = config()->array('corporate.map_provider_names');
@endphp

{{-- A place without a map library or an embed: the address, the coordinates, the opening hours and links that open the place in the visitor's own map app. Nothing is requested from a map provider before a link is followed. --}}
<section aria-labelledby="{{ $headingId }}" {{ $attributes->class('flex min-w-0 flex-col border border-border bg-surface') }} data-map-card>
    <div class="blueprint flex flex-col items-center justify-center gap-title-desc border-b border-border px-card py-8 text-center">
        <x-store.icon name="map-pin" size="xl" class="text-action-primary" />
        <p class="type-data break-words"><bdi dir="ltr">{{ $latitude }}, {{ $longitude }}</bdi></p>
    </div>
    <div class="flex min-w-0 flex-col gap-stack p-card">
        <address class="flex min-w-0 flex-col gap-title-desc-tight not-italic">
            <{{ $tag }} id="{{ $headingId }}" class="type-card-title break-words">{{ $name }}</{{ $tag }}>
            <p class="type-description wrap-anywhere">{{ $address }}</p>
            @if ($phone !== null)
                <p class="type-body"><x-store.link :href="'tel:'.$phone" class="tap inline-flex min-h-11 items-center underline" :mark="false"><bdi dir="ltr">{{ $phone }}</bdi></x-store.link></p>
            @endif
        </address>
        @if ($hours !== [])
            <div class="flex min-w-0 flex-col gap-title-desc">
                <{{ $subTag }} class="type-card-title">{{ __('corporate.map.hours') }}</{{ $subTag }}>
                <dl class="type-body flex flex-col">
                    @foreach ($hours as $day => $range)
                        <div class="flex flex-wrap justify-between gap-x-4 border-b border-border py-1 last:border-b-0"><dt class="min-w-0 wrap-anywhere">{{ $day }}</dt><dd class="min-w-0 wrap-anywhere">{{ $range === '' ? __('corporate.map.closed') : $range }}</dd></div>
                    @endforeach
                </dl>
            </div>
        @endif
        <div class="flex min-w-0 flex-col gap-title-desc">
            <div><x-store.button :href="$links['google_directions']" variant="primary" size="md">{{ __('corporate.map.directions') }}<span class="sr-only">: {{ $name }}</span></x-store.button></div>
            <ul class="flex flex-wrap gap-2" aria-label="{{ __('corporate.map.open_in') }}">
                @foreach ($providers as $provider => $label)
                    <li><x-store.button :href="$links[$provider]" variant="secondary" size="sm">{{ $label }}</x-store.button></li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
