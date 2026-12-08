@props(['number', 'group' => 'fn'])

{{-- The mark of a footnote in running text (design-system.md §8). It points at the note in x-store.footnote-list and carries the id the note links back to. --}}
<sup {{ $attributes->class('text-xs') }} data-footnote-ref><x-store.link :href="'#'.$group.'-note-'.$number" id="{{ $group }}-ref-{{ $number }}" role="doc-noteref" aria-label="{{ __('media.footnote_label', ['number' => $number]) }}" class="px-0.5 text-link underline underline-offset-2">{{ $number }}</x-store.link></sup>
