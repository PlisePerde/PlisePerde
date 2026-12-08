@props(['action', 'name', 'search' => '', 'topics' => [], 'filtered' => false])

{{-- Search and topic links of the blog index. A plain form, so it works without scripts. --}}
<div class="flex min-w-0 flex-col gap-stack" data-blog-tools>
    <form action="{{ $action }}" method="get" role="search" class="flex max-w-md flex-wrap items-end gap-action">
        <div class="min-w-0 grow">
            <x-store.field :name="$name" :for="'blog-'.$name" :label="__('blog.search')">
                <x-store.input :name="$name" :id="'blog-'.$name" type="search" :value="$search" maxlength="100" />
            </x-store.field>
        </div>
        <x-store.button type="submit" variant="secondary">{{ __('blog.search_action') }}</x-store.button>
    </form>
    @if ($topics !== [] || $filtered)
        <nav aria-label="{{ __('blog.topics') }}">
            <ul role="list" class="flex flex-wrap gap-x-2 gap-y-4">
                <li class="min-w-0"><x-store.chip :href="$action" :selected="! $filtered" :aria-current="$filtered ? null : 'page'">{{ __('blog.all') }}</x-store.chip></li>
                @foreach ($topics as $topic)
                    <li class="min-w-0"><x-store.chip :href="$topic['url']" :selected="$topic['current']" :aria-current="$topic['current'] ? 'page' : null">{{ $topic['label'] }}</x-store.chip></li>
                @endforeach
            </ul>
        </nav>
    @endif
</div>
