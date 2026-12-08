@props(['href', 'mark' => true, 'external' => null, 'download' => false, 'fileType' => null, 'fileSize' => null, 'icon' => null, 'iconPosition' => 'start', 'prefetch' => true, 'standalone' => false])

{{-- A link to another website leaves the installed app: it opens in the browser and carries a mark (mobile-pwa.md section 5).
     An icon-only link passes :mark="false". A null attribute from a caller must not erase the safe default.
     Additive props: external forces the new-tab behaviour for an address on this site, download turns the link into a file download
     with the file type and size after the text, icon draws a leading or trailing icon. --}}

@php
    $href = \App\Services\Routing\SiteUrl::relative((string) $href);
    $navigation = app(\App\Services\Store\LinkNavigation::class);
    $outside = $navigation->isOutsideWebLink($href);
    $forced = $external === true && ! $outside;
    $files = app(\App\Services\Store\Media\FileFacts::class);
    $details = array_values(array_filter([$fileType ?? ($download !== false ? $files->label((string) $href) : null), $files->size($fileSize)], static fn (?string $part): bool => $part !== null && $part !== ''));
    $defaults = $forced ? ['rel' => 'noopener', 'target' => '_blank'] : ($download !== false ? [] : $navigation->attributes($href));
    // A link whose click an action of the page takes over stays a plain link: client-side navigation would run beside the action.
    $defaults = $prefetch ? $defaults : array_diff_key($defaults, [config()->string('navigation.prefetch_attribute') => true]);
    $defaults = $download !== false ? [...$defaults, 'download' => is_string($download) && $download !== '' ? $download : true, 'data-link-download' => true] : $defaults;
    $hasIcon = $icon !== null;
    $bag = $attributes->filter(static fn (mixed $value): bool => $value !== null)->merge($defaults);
    $bag = $hasIcon ? $bag->class('inline-flex min-w-0 max-w-full items-center gap-1.5') : $bag;
    // A link that stands on its own line takes presses on 44px; a link inside a sentence does not need it.
    $bag = $standalone ? $bag->class('tap inline-flex min-w-11 max-w-full items-center') : $bag;
    // Inside a flex link the text needs a box of its own, or a long word cannot wrap. Printed without a Blade condition, so a link
    // inside a Livewire view gets no morph markers around its text.
    $content = $hasIcon || $standalone ? new \Illuminate\Support\HtmlString('<span class="min-w-0 wrap-anywhere">'.$slot.'</span>') : $slot;
    $iconHtml = static fn (string $name, string $classes, string $marker): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render('<x-store.icon :name="$name" :size="$classes" '.$marker.' />', ['name' => $name, 'classes' => $classes]));
    $leading = $hasIcon && $iconPosition !== 'end' ? $iconHtml((string) $icon, 'sm', 'data-link-icon="start"') : '';
    $trailing = $hasIcon && $iconPosition === 'end' ? $iconHtml((string) $icon, 'sm', 'data-link-icon="end"') : '';
    $detailText = $details !== [] ? new \Illuminate\Support\HtmlString('<span class="ms-1 text-text-muted no-underline" data-file-details>('.e(implode(', ', $details)).')</span>') : '';
    $markHtml = ($outside || $forced) && $mark ? new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render('<x-store.icon name="arrow-top-right-on-square" size="sm" class="ms-1 inline-block" data-external-mark />').'<span class="sr-only"> ('.e($forced ? __('media.opens_new_tab') : __('external_link.opens_outside')).')</span>') : '';
@endphp
<a href="{{ $href }}" {{ $bag }}>{{ $leading }}{{ $content }}{{ $trailing }}{{ $detailText }}{{ $markHtml }}</a>
