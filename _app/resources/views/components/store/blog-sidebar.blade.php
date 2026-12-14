@props(['action', 'name', 'search' => '', 'categories' => [], 'current' => null, 'allUrl' => null, 'bare' => false])

{{-- The side column (bare: inside a column that already sets the width and sticks) of the blog pages (the width and the group lines of the listing filters): the search first, then the categories with their post counts. A plain form and plain links, so it works without scripts. --}}
<aside aria-label="{{ __('blog.sidebar') }}" {{ $attributes->class(['flex min-w-0 flex-col gap-form-section', 'blog-sidebar w-full shrink-0 basis-64 lg:w-64 lg:max-w-64' => ! $bare, 'w-full' => $bare]) }} data-blog-sidebar>
    <div class="group-rule flex min-w-0 flex-col gap-title-desc pb-stack" data-blog-search>
        <form action="{{ $action }}" method="get" role="search" aria-label="{{ __('blog.search') }}" class="flex min-w-0 flex-col gap-field-gap">
            <x-store.field :name="$name" :for="'blog-'.$name" :label="__('blog.search')">
                <x-store.input :name="$name" :id="'blog-'.$name" type="search" :value="$search" maxlength="100" />
            </x-store.field>
            <x-store.button type="submit" variant="secondary">{{ __('blog.search_action') }}</x-store.button>
        </form>
    </div>
    @if ($categories !== [])
        <nav aria-labelledby="blog-sidebar-categories" class="group-rule flex min-w-0 flex-col gap-title-desc pb-stack" data-blog-categories>
            <h2 class="type-label break-words text-text-strong" id="blog-sidebar-categories">{{ __('blog.topics') }}</h2>
            <ul role="list" class="flex min-w-0 flex-col">
                @if ($allUrl !== null)
                    <li class="min-w-0"><x-store.link :href="$allUrl" class="tap type-body flex items-center justify-between gap-action px-2 hover:bg-surface-muted hover:text-action-primary">{{ __('blog.all_posts') }}</x-store.link></li>
                @endif
                @foreach ($categories as $category)
                    @php($active = $current !== null && $category['path'] === $current)
                    <li class="min-w-0">
                        <x-store.link :href="$category['path']" @class(['tap type-body flex items-center justify-between gap-action px-2 hover:bg-surface-muted hover:text-action-primary', 'font-semibold bg-surface-muted' => $active]) :aria-current="$active ? 'page' : null">
                            <span class="min-w-0 break-words">{{ $category['name'] }}</span>
                            <span class="type-caption shrink-0">{{ $category['count'] }}</span>
                        </x-store.link>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
</aside>
