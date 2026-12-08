@props(['items', 'title' => null, 'description' => null, 'contact' => null, 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'press-'.substr(md5((string) $title.count($items)), 0, 8);
@endphp

{{-- The press kit: an introduction, the downloadable brand files and the press contact. It is the resource list with a heading and a way to ask for more. --}}
<section aria-labelledby="{{ $headingId }}" {{ $attributes->class('flex min-w-0 flex-col gap-group border border-border bg-surface p-panel') }} data-press-kit>
    <x-store.title-block :title="$title ?? __('corporate.press.title')" :level="$level" :id="$headingId" :description="$description" />
    <x-store.resource-list :items="$items" :level="$level + 1" :title="__('corporate.press.files')" />
    @if ($contact !== null)
        <p class="type-body">{{ __('corporate.press.contact') }} <x-store.link :href="$contact['href']" class="tap inline-flex min-h-11 max-w-full items-center wrap-anywhere underline" :mark="false">{{ $contact['label'] }}</x-store.link></p>
    @endif
</section>
