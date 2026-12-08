@props(['caption', 'rows', 'columns' => [], 'selectable' => false, 'name' => null, 'selected' => null])

@php
    $captionId = 'structured-list-'.substr(md5((string) $caption), 0, 8);
@endphp

{{-- Rows of related facts (design-system.md §8). With columns it is the shared x-store.data-table: the first cell names the row, and it can be selectable (one radio per row); without columns it is a list of terms and descriptions. --}}
@if ($columns !== [])
    <x-store.data-table :caption="$caption" :columns="$columns" :rows="$rows" :selectable="$selectable" :name="$name" :selected="$selected" empty="" data-structured-list="table" {{ $attributes }} />
@else
    <div {{ $attributes->class('min-w-0') }} data-structured-list="definitions">
        <p id="{{ $captionId }}" class="type-label break-words pb-title-desc text-text-strong">{{ $caption }}</p>
        <dl aria-labelledby="{{ $captionId }}" class="type-body flex flex-col border-t border-border">
            @foreach ($rows as $row)
                <div class="flex flex-col gap-1 border-b border-border py-2 sm:flex-row sm:gap-4">
                    <dt class="min-w-0 break-words font-medium sm:w-1/3">{{ $row['term'] }}</dt>
                    <dd class="min-w-0 flex-1 break-words">{{ $row['description'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endif
