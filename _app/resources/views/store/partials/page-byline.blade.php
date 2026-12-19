{{-- Who wrote a content page and when it last changed (E-E-A-T): the guide and comparison pages and the models page's guide. --}}
<p class="type-caption" data-byline>
    @if ($byline['author'])@if ($byline['authorUrl'])<x-store.link rel="author" :href="$byline['authorUrl']">{{ __('store.blog.by', ['author' => $byline['author']]) }}</x-store.link>@else{{ __('store.blog.by', ['author' => $byline['author']]) }}@endif · @endif
    @if ($byline['published'])<time datetime="{{ $byline['published']->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($byline['published']) }}</time>@endif
    @if ($byline['updated'])@if ($byline['author'] || $byline['published']) · @endif{{ __('store.blog.updated') }} <time datetime="{{ $byline['updated']->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($byline['updated']) }}</time>@endif
</p>
