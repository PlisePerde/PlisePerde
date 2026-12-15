@props(['items'])

<ul {{ $attributes->class('card-grid store-grid grid md:grid-cols-3 lg:grid-cols-6') }}>
    @foreach ($items as $item)
        <li class="relative aspect-square">
            <a href="{{ $item->permalink }}" target="_blank" rel="noopener" class="block size-full">
                <img src="{{ $item->imageUrl }}" alt="{{ $item->caption !== null ? \Illuminate\Support\Str::limit($item->caption, 120) : __('home_content.instagram.post') }}" @if (filled($item->caption !== null ? \Illuminate\Support\Str::limit($item->caption, 120) : __('home_content.instagram.post'))) title="{{ $item->caption !== null ? \Illuminate\Support\Str::limit($item->caption, 120) : __('home_content.instagram.post') }}" @endif class="size-full object-cover" loading="lazy" decoding="async" width="320" height="320">
                @if ($item->type !== \App\Data\Social\SocialMediaItem::IMAGE)
                    <span class="type-eyebrow absolute inset-e-2 top-2 border border-border bg-surface px-2 py-1">{{ __('home_content.instagram.types.'.$item->type) }}</span>
                @endif
            </a>
        </li>
    @endforeach
</ul>
