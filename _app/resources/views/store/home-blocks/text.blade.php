<section class="section-space-top flex max-w-(--container-prose) min-w-0 flex-col gap-title-desc">
    @if (isset($block['title']))
        <h2 class="type-section-title break-words">{{ $block['title'] }}</h2>
    @endif
    <x-store.prose>
        @foreach (preg_split('/\R{2,}/u', $block['text']) ?: [] as $paragraph)
            <p>{!! nl2br(e($paragraph)) !!}</p>
        @endforeach
    </x-store.prose>
</section>
