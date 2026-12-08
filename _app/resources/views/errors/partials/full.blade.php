@php($title = __("errors.$code.title"))
<x-store.standalone-shell :title="$title">
    @include('errors.partials.panel')
</x-store.standalone-shell>
