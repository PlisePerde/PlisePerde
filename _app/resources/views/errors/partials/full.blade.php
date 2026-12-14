@php($title = __("errors.$code.title"))
<x-store.standalone-shell :title="$title" :heading="__('errors.label', ['code' => $code])">
    @include('errors.partials.panel')
</x-store.standalone-shell>
