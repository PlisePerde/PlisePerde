@props(['certificates' => [], 'id' => 'certificates'])

{{-- Certificates the shop holds a document for, each opening that document (T-02). --}}
@if ($certificates !== [])
    <section {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} aria-labelledby="{{ $id }}-heading" data-certificates>
        <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('eu_obligations.certificates') }}</h2>
        <ul role="list" class="flex min-w-0 flex-wrap gap-action">
            @foreach ($certificates as $certificate)
                <li class="min-w-0 max-w-full"><x-store.button variant="secondary" :href="$certificate['url']" target="_blank" rel="noopener" :prefetch="false"><x-store.icon name="arrow-down-tray" size="sm" /><span class="min-w-0 break-words">{{ $certificate['name'] }}</span><span class="sr-only">: {{ __('eu_obligations.certificate_document') }}</span></x-store.button></li>
            @endforeach
        </ul>
    </section>
@endif
