@props(['title', 'client' => null, 'challenge' => null, 'result' => null, 'metrics' => [], 'image' => null, 'alt' => '', 'href' => null, 'level' => 3])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
@endphp

{{-- A customer success story: the client, the challenge, the result and up to three key figures; the link covers the card. --}}
<article {{ $attributes->class('card-focus flex min-w-0 flex-col border border-border bg-surface') }} data-case-study-card>
    @if ($image !== null)
        <x-store.responsive-image :image="$image" :alt="$alt" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" loading="lazy" class="h-auto w-full border-b border-border object-cover" />
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-stack p-card">
        <div class="flex min-w-0 flex-col gap-eyebrow-title">
            @if ($client !== null)
                <p class="type-eyebrow">{{ $client }}</p>
            @endif
            <{{ $tag }} class="type-card-title break-words">{{ $title }}</{{ $tag }}>
        </div>
        @if ($challenge !== null || $result !== null)
            <dl class="type-body flex flex-col gap-title-desc">
                @if ($challenge !== null)
                    <div class="min-w-0"><dt class="type-label text-text-strong">{{ __('corporate.case_study.challenge') }}</dt><dd class="break-words">{{ $challenge }}</dd></div>
                @endif
                @if ($result !== null)
                    <div class="min-w-0"><dt class="type-label text-text-strong">{{ __('corporate.case_study.result') }}</dt><dd class="break-words">{{ $result }}</dd></div>
                @endif
            </dl>
        @endif
        @if ($metrics !== [])
            <dl class="metric-grid grid gap-title-desc border-t border-border pt-stack" data-case-study-metrics>
                @foreach (array_slice($metrics, 0, 3) as $metric)
                    <div class="flex min-w-0 flex-col-reverse"><dt class="type-caption">{{ $metric['label'] }}</dt><dd class="type-price-lg break-words">{{ $metric['value'] }}</dd></div>
                @endforeach
            </dl>
        @endif
        @if ($href !== null)
            <x-store.link :href="$href" class="stretch-link tap type-label mt-auto inline-flex items-center gap-1 text-action-primary hover:text-action-primary-hover">{{ __('corporate.case_study.read') }}<span class="sr-only">: {{ $title }}</span><x-store.icon name="arrow-right" size="sm" /></x-store.link>
        @endif
    </div>
</article>
