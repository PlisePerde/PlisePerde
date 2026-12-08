@php
    $mails = array_keys($registry->mails());
    $pdfs = array_keys($registry->pdfs());
    $missingMails = array_values(array_diff($pages->mailTemplates(), array_map(fn (string $key): string => explode('--', $key)[0], $mails)));
    $missingPdfs = array_values(array_diff($pages->pdfTemplates(), array_map(fn (string $key): string => explode('--', $key)[0], $pdfs)));
@endphp

<div class="specimen-groups" data-styleguide-documents>
    <div class="flex flex-col gap-4">
        <h3 class="heading-card">Mails ({{ count($mails) }})</h3>
        <p class="max-w-prose text-gray-700">Each mail is built from sample records that are rolled back, in the shop's language. Every link opens in a new tab.</p>
        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($mails as $key)
                <li class="flex min-w-0 flex-wrap items-center justify-between gap-x-3 border border-gray-200 px-3">
                    <span class="min-w-0 flex-1 basis-40 break-all py-3 tabular-nums text-xs">{{ $key }}</span>
                    <span class="flex shrink-0 gap-3 text-sm">
                        <x-store.link :href="'/_styleguide/mail/'.$key.'/'" target="_blank" rel="noopener" class="tap inline-flex min-w-11 items-center justify-center underline">HTML</x-store.link>
                        <x-store.link :href="'/_styleguide/mail/'.$key.'/?format=text'" target="_blank" rel="noopener" class="tap inline-flex min-w-11 items-center justify-center underline">Text</x-store.link>
                    </span>
                </li>
            @endforeach
        </ul>
        @if ($missingMails !== [])
            <x-store.alert variant="warning">No preview yet: {{ implode(', ', $missingMails) }}</x-store.alert>
        @endif
    </div>

    <div class="flex flex-col gap-4">
        <h3 class="heading-card">PDF documents ({{ count($pdfs) }})</h3>
        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($pdfs as $key)
                <li class="flex min-w-0 flex-wrap items-center justify-between gap-x-3 border border-gray-200 px-3">
                    <span class="min-w-0 flex-1 basis-40 break-all py-3 tabular-nums text-xs">{{ $key }}</span>
                    <span class="flex shrink-0 gap-3 text-sm">
                        <x-store.link :href="'/_styleguide/pdf/'.$key.'/'" target="_blank" rel="noopener" class="tap inline-flex min-w-11 items-center justify-center underline">PDF</x-store.link>
                        <x-store.link :href="'/_styleguide/pdf/'.$key.'/?format=html'" target="_blank" rel="noopener" class="tap inline-flex min-w-11 items-center justify-center underline">HTML</x-store.link>
                    </span>
                </li>
            @endforeach
        </ul>
        @if ($missingPdfs !== [])
            <x-store.alert variant="warning">No preview yet: {{ implode(', ', $missingPdfs) }}</x-store.alert>
        @endif
    </div>
</div>
