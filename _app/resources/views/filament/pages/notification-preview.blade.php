@php
    $language = is_string($language ?? null) ? $language : app(\App\Services\Localization\Locales::class)->default()->code;
    $title = trans()->has('mail_templates.'.$key) ? __('mail_templates.'.$key) : $key;
    $html = is_string($html ?? null) ? $html : \App\Filament\Pages\NotificationTemplates::previewHtml($key, $language);
@endphp
<iframe @class(['h-[32rem] w-full border', 'mx-auto max-w-sm' => ($narrow ?? false) === true]) sandbox="" title="{{ $title }}" srcdoc="{{ $html }}"></iframe>
