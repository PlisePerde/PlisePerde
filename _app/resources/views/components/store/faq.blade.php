@props(['items', 'id' => 'faq', 'level' => 2, 'bare' => false])

{{-- The one question and answer list. bare draws the list alone, for a place that has its own heading and width. --}}
@if ($items !== [])
    @if ($bare)
        <dl {{ $attributes->class('flex min-w-0 flex-col border-t border-border') }} data-faq-list>
            @foreach ($items as $item)
                <div class="flex min-w-0 flex-col gap-title-desc-tight border-b border-border py-card">
                    <dt class="type-card-title break-words">{{ $item['question'] }}</dt>
                    <dd class="rich-text">{{ \App\Services\Content\RichText::render($item['answer']) }}</dd>
                </div>
            @endforeach
        </dl>
    @else
        <section {{ $attributes->class('container-page section-space-bottom') }} aria-labelledby="{{ $id }}-heading">
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('seo.faq')" :level="$level" :id="$id.'-heading'" />
                <x-store.faq :items="$items" :bare="true" />
            </div>
        </section>
    @endif
@endif
