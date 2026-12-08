@props(['url', 'label'])
<p style="margin:24px 0 8px"><a href="{{ $url }}" style="display:inline-block;min-height:44px;line-height:44px;padding:0 24px;background:{{ app(\App\Services\Appearance\BrandColour::class)->primary() }};color:#ffffff;text-decoration:none;font-size:15px">{{ $label }}</a></p>
<p class="m-muted" style="margin:0;font-size:12px;line-height:1.5;color:#525252;word-break:break-all">{{ $url }}</p>
