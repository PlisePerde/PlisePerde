@props(['rowFacts' => [], 'tagsFact' => null])

{{-- The product's short facts in a divided row and its tags in a bordered line of their own. --}}
<div {{ $attributes->class(['flex min-w-0 flex-col gap-title-desc']) }}>
    @if ($rowFacts !== [])
        <div class="grid min-w-0 grid-flow-col auto-cols-fr divide-x divide-border border border-border *:min-w-0 *:px-2 *:py-title-desc max-sm:grid-flow-row max-sm:divide-x-0 max-sm:divide-y" data-product-facts>
            @foreach ($rowFacts as $fact)
                <p class="type-data break-words" data-product-fact="{{ $fact['key'] }}">@isset($fact['region'])<span class="inline-flex items-center gap-1.5 align-middle"><span>{{ $fact['page_label'] ?? $fact['label'] }}: <bdi>{{ $fact['value'] }}</bdi></span><x-store.flag :tag="'und-'.$fact['region']" :only-drawn="true" class="w-[calc(--spacing(5.25)*0.8)]" /></span>@else{{ $fact['page_label'] ?? $fact['label'] }}: <bdi>{{ $fact['value'] }}</bdi>@endisset</p>
            @endforeach
        </div>
    @endif
    @if ($tagsFact)
        <div class="min-w-0 overflow-hidden border border-border" data-product-fact="tags">
            <ul role="list" aria-label="{{ $tagsFact['page_label'] ?? $tagsFact['label'] }}" class="-me-px flex min-w-0 flex-wrap divide-x divide-border *:min-w-0 *:grow *:px-2 *:py-title-desc">
                <li class="type-data break-words"><span class="font-medium">{{ $tagsFact['page_label'] ?? $tagsFact['label'] }}:</span></li>
                @foreach ($tagsFact['items'] ?? [$tagsFact['value']] as $tag)
                    <li class="type-data break-words"><bdi>{{ $tag }}</bdi></li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
