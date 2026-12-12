{{-- Every client error without a page of its own (400, 405, 408, 413, 414, 422 …); a code without a text of its own is shown as 400. --}}
@php($status = $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $exception->getStatusCode() : 400)
@include('errors.page', ['code' => \Illuminate\Support\Facades\Lang::has("errors.$status.title") ? $status : 400])
