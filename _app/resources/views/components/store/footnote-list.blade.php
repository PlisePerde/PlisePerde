@props(['notes', 'group' => 'fn'])

@php
    $notes = collect($notes)->values();
@endphp

@if ($notes->isNotEmpty())
    {{-- The notes of one text: an ordered list whose items link back to the mark that cites them (WAI-ARIA Digital Publishing: doc-endnotes). --}}
    <section role="doc-endnotes" aria-label="{{ __('media.footnotes_label') }}" {{ $attributes->class('border-t border-border pt-4') }} data-footnote-list>
        <ol class="flex list-none flex-col gap-2 ps-0 text-sm text-text-muted">
            @foreach ($notes as $index => $note)
                @php($number = $note['number'] ?? $index + 1)
                <li id="{{ $group }}-note-{{ $number }}" role="doc-endnote" class="flex gap-2">
                    <span class="type-data shrink-0" aria-hidden="true">{{ $number }}</span>
                    <span class="min-w-0">{{ $note['text'] }}
                        <x-store.link :href="'#'.$group.'-ref-'.$number" role="doc-backlink" aria-label="{{ __('media.footnote_back', ['number' => $number]) }}" class="tap ms-1 inline-flex min-w-11 items-center justify-center align-middle text-text-strong"><x-store.icon name="arrow-uturn-left" size="size-3.5" /></x-store.link>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
@endif
