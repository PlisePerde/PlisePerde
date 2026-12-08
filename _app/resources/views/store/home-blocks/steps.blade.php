<section class="section-space-top min-w-0">
    @if (isset($block['title']))
        <x-store.section-heading :title="$block['title']" :number="$number" />
    @endif
    <ol class="card-grid grid grid-cols-1 md:grid-cols-3">
        @foreach ($block['items'] as $index => $step)
            <li class="card-tile flex min-w-0 flex-col gap-title-desc p-card">
                <span class="type-eyebrow">{{ sprintf('%02d', $index + 1) }}</span>
                <h3 class="type-card-title break-words">{{ $step['title'] }}</h3>
                <p class="type-description">{{ $step['text'] }}</p>
            </li>
        @endforeach
    </ol>
</section>
