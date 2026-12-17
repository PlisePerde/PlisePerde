@php
    $parts = \App\Services\Content\PageBlocks::headedParts($blocks);
    // A part that holds an accordion of questions is too tall for a cell: it follows the grid at full width.
    $holdsQuestions = static fn (array $part): bool => in_array('faq', array_column($part['blocks'], 'type'), true);
    $questionParts = $parts === null ? [] : array_values(array_filter($parts, $holdsQuestions));
    $parts = $parts === null ? null : array_values(array_filter($parts, static fn (array $part): bool => ! $holdsQuestions($part)));
    $parts = $parts === [] && $questionParts === [] ? null : $parts;
    $partColumns = [1 => '', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-2'];
    $number = static fn (int $position): string => str_pad((string) $position, 2, '0', STR_PAD_LEFT);
@endphp

{{-- The page's own text: each heading with its paragraphs is one numbered cell; a text that does not split that way is drawn as written. --}}
@if ($parts !== null)
    @if ($parts !== [])
    <section class="container-page section-space-bottom min-w-0" aria-label="{{ $label }}" data-page-text-parts>
        <ul role="list" class="grid gap-px border border-border bg-border {{ $partColumns[count($parts)] ?? 'lg:grid-cols-3' }}">
            @foreach ($parts as $part)
                <li class="flex min-w-0 flex-col gap-stack bg-surface p-card">
                    <span aria-hidden="true" class="type-data tabular-nums text-action-primary">{{ $number($loop->iteration) }}</span>
                    <h2 class="type-section-title break-words">{{ $part['title'] }}</h2>
                    <x-store.content-blocks :blocks="$part['blocks']" />
                </li>
            @endforeach
        </ul>
    </section>
    @endif
    @foreach ($questionParts as $part)
        <section class="container-page section-space-bottom flex min-w-0 flex-col gap-group" aria-labelledby="page-part-questions-{{ $loop->iteration }}" data-page-text-questions>
            <h2 id="page-part-questions-{{ $loop->iteration }}" class="type-section-title break-words">{{ $part['title'] }}</h2>
            <x-store.content-blocks :blocks="$part['blocks']" />
        </section>
    @endforeach
@elseif ($blocks !== [])
    <article class="container-page section-space-bottom min-w-0">
        <x-store.content-blocks :blocks="$blocks" />
    </article>
@endif
