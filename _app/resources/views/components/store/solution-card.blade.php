@props(['title', 'summary' => null, 'href' => null, 'linkLabel' => null, 'icon' => null, 'image' => null, 'alt' => '', 'eyebrow' => null, 'items' => [], 'level' => 3])

<x-store.offer-card kind="solution" :title="$title" :summary="$summary" :href="$href" :link-label="$linkLabel" :icon="$icon" :image="$image" :alt="$alt" :eyebrow="$eyebrow" :items="$items" :level="$level" {{ $attributes }} />
