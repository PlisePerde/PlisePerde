@props(['locale', 'brand', 'preferences' => true])
@php
    $chrome = app(\App\Services\Messaging\Mail\MailChrome::class);
    $logos = $chrome->logos();
    $lightLogo = $logos['light'] ?? $logos['dark'];
    $darkLogo = $logos['light'] === null ? null : $logos['dark'];
    // The hidden summary a mail client shows next to the subject: the first words of the message, at most 90 characters.
    $preheader = \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) preg_replace('#<h1[^>]*>.*?</h1>#su', ' ', (string) $slot))))), 89, '…');
    $footerLines = $chrome->footerLines($locale);
    $preferencesUrl = $preferences ? $chrome->preferencesUrl($locale) : null;
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{{ $title }}</title>
<style>
.m-logo-dark { display: none; }
@media (prefers-color-scheme: dark) {
    .m-page { background: #0a0a0a !important; }
    .m-card { background: #171717 !important; border-color: #404040 !important; }
    .m-text { color: #fafafa !important; }
    .m-line { border-color: #404040 !important; }
    .m-muted { color: #a3a3a3 !important; }
    .m-logo-light.m-has-dark { display: none !important; }
    .m-logo-dark { display: block !important; }
}
@media (max-width: 600px) {
    .m-pad { padding-left: 16px !important; padding-right: 16px !important; }
}
</style>
</head>
<body class="m-page m-text" style="margin:0;background:#fafafa;font-family:Arial,sans-serif;color:#171717">
@if ($preheader !== '')
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#fafafa" data-preheader>{{ $preheader }}</div>
@endif
<table class="m-page" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fafafa"><tr><td align="center" style="padding:24px 16px">
<table class="m-card" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e5e5e5">
<tr><td class="m-line m-pad" style="padding:24px;border-bottom:1px solid #e5e5e5;font-size:18px;font-weight:700">@if ($lightLogo)<img src="{{ $lightLogo }}" alt="{{ $brand }}" @class(['m-logo-light', 'm-has-dark' => $darkLogo !== null]) height="32" style="display:block;height:32px;width:auto;border:0">@if ($darkLogo)<img src="{{ $darkLogo }}" alt="{{ $brand }}" class="m-logo-dark" height="32" style="display:none;height:32px;width:auto;border:0">@endif @else{{ $brand }}@endif</td></tr>
<tr><td class="m-pad" style="padding:32px 24px">
{{ $slot }}
{{ app(\App\Services\Messaging\Templates\StaffTextBlock::class)->html() }}
</td></tr>
<tr><td class="m-line m-muted m-pad" style="padding:16px 24px;border-top:1px solid #e5e5e5;font-size:12px;line-height:1.6;color:#525252">{{ $footer }}
@if ($footerLines !== [])
<p style="margin:12px 0 0">@foreach ($footerLines as $line){{ $line }}@if (! $loop->last)<br>@endif @endforeach</p>
@endif
@if ($preferencesUrl)
<p style="margin:12px 0 0"><a href="{{ $preferencesUrl }}" style="color:inherit">{{ __('mail.chrome.preferences', [], $locale) }}</a></p>
@endif
</td></tr>
</table>
</td></tr></table>
</body>
</html>
