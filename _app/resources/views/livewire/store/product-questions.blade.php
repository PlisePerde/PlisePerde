{{-- The tab panel around this list carries the heading, so none is repeated here. --}}
<section class="flex min-w-0 flex-col gap-group" aria-label="{{ __('store.questions.title') }}">
    @if ($voteNotice)
        <x-store.alert variant="danger">{{ $voteNotice }}</x-store.alert>
    @endif

    @if ($items !== [])
        <dl class="flex min-w-0 flex-col gap-stack">
            @foreach ($items as $item)
                <div class="min-w-0 border border-border p-card">
                    <dt class="type-card-title break-words">{{ $item['question'] }} <span class="type-caption block">{{ $item['author'] }} · {{ $item['date'] }}</span></dt>
                    @if ($item['locale'] !== app()->getLocale())
                        <dd class="type-caption">{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($item['locale'], app()->getLocale())]) }}</dd>
                    @endif
                    @if ($item['edited'])
                        <dd><x-store.edited-notice /></dd>
                    @endif
                    <dd class="type-body mt-title-desc break-words"><strong>{{ $brandName }}:</strong> {{ $item['answer'] }}</dd>
                    <dd class="mt-title-desc flex flex-wrap gap-action" wire:key="vote-{{ $item['id'] }}">
                        <x-store.button variant="link" wire:click="vote({{ \Illuminate\Support\Js::from($item['id']) }}, true)">{{ __('store.questions.helpful') }} ({{ $item['helpful'] }})</x-store.button>
                        <x-store.button variant="link" wire:click="vote({{ \Illuminate\Support\Js::from($item['id']) }}, false)">{{ __('store.questions.unhelpful') }} ({{ $item['unhelpful'] }})</x-store.button>
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    <livewire:store.product-question-form :product-id="$productId" lazy />
</section>
