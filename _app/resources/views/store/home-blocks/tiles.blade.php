{{-- Picture tiles that lead somewhere, e.g. by room, need or window type (A-03). --}}
<section class="section-space-top min-w-0">
    @if (isset($block['title']))
        <x-store.section-heading :title="$block['title']" :number="$number" />
    @endif
    <x-store.grid class="lg:grid-cols-4">
        @foreach ($block['items'] as $tile)
            <li class="min-w-0">
                <x-store.link :href="$tile['url']" class="tap group flex h-full min-w-0 flex-col">
                    <span class="blueprint block aspect-4/3 overflow-hidden">
                        @if ($tile['image'] !== null)
                            <img src="{{ $tile['image']->url }}" srcset="{{ $tile['image']->srcset }}" sizes="(min-width: 1024px) 25vw, 50vw" alt="" width="{{ $tile['image']->width }}" height="{{ $tile['image']->height }}" loading="lazy" decoding="async" class="size-full object-cover">
                        @endif
                    </span>
                    <span class="type-card-title flex min-w-0 items-center justify-between gap-2 py-card-compact group-hover:text-action-primary"><span class="min-w-0 break-words">{{ $tile['label'] }}</span><x-store.icon name="arrow-right" size="sm" /></span>
                </x-store.link>
            </li>
        @endforeach
    </x-store.grid>
</section>
