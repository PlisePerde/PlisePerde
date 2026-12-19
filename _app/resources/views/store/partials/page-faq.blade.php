@php
    $rule = 'bg-text-strong/50';
    $headingId = \App\Services\Content\HeadingAnchors::slug(__('seo.faq'));
@endphp
{{-- The questions of a page with the site-wide FAQ search beside them (spec 097 design.md): the "Teknik Föy" heading of the home article, then the finder. The questions are the page's own FAQ list (seo.{locale}.faq), the same pairs its FAQPage data carries. It lies on the grey band of the blog shelf (DS-45z12), so a question turns white under the pointer. --}}
<section class="full-bleed mt-section min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="{{ $headingId }}" data-page-faq>
    <div class="container-page min-w-0">
        <div class="flex min-w-0 flex-col gap-title-desc border-b border-border pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
            <div class="flex min-w-0 items-center gap-3">
                <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                <h2 id="{{ $headingId }}" class="type-display min-w-0 text-balance break-words">{{ __('seo.faq') }}</h2>
            </div>
            @if ($count > 0)
                <p class="type-caption flex shrink-0 items-center gap-1.5"><x-store.icon name="chat-bubble-left-right" size="sm" />{{ trans_choice('faq_finder.count', $count, ['count' => $count]) }}</p>
            @endif
        </div>
        <div class="mt-group min-w-0 [&_[data-accordion-trigger]:hover]:bg-surface">
            <livewire:store.faq-finder :asked-on="$askedOn" :target="$target" />
        </div>
    </div>
</section>
