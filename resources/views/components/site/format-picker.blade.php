{{--
    Ported from FormatPicker.astro. Each link is a signed URL to the download
    endpoint, valid for a week, so the page works on a device that has never
    seen the cookie. On a page with the gate, where there are no signed
    links, the links are plain and the cg_lead cookie authorises them.

    $formats: what this resource is offered in (ResourceGateController::formatsFor).
    A designed guide is a PDF alone.
--}}
@props(['slug', 'links' => [], 'formats' => null])

@php
    $formats = $formats ?? (array_keys($links) ?: ['pdf', 'docx', 'md']);
    $href = fn (string $format): string => $links[$format] ?? "/api/resources/{$slug}/download?format={$format}";
    $secondary = 'inline-block rounded-full border border-text-primary px-5 py-2.5 text-[15px] font-semibold text-text-primary no-underline hover:bg-text-primary hover:text-bg-primary';
    $labels = ['pdf' => 'PDF', 'docx' => 'DOCX', 'md' => 'Markdown'];
    $pdfOnly = $formats === ['pdf'];
@endphp

<div data-format-picker data-slug="{{ $slug }}">
    <span class="mb-4 block h-1 w-10 rounded-full bg-accent" aria-hidden="true"></span>
    <p class="text-[13px] font-semibold tracking-[0.08em] text-accent uppercase">You're in</p>
    <h2 class="mt-3 font-display text-[32px] leading-[1.05]">{{ $pdfOnly ? 'Download the guide' : 'Pick a format' }}</h2>
    <p class="mt-3 text-[15px] leading-[1.6] text-text-secondary">{{ $pdfOnly ? 'A PDF, ready to print or save.' : 'Markdown is the source. PDF and DOCX are branded renders.' }}</p>

    <div class="mt-6 flex flex-wrap gap-3">
        @foreach ($formats as $i => $format)
            {{-- Signed links (the thanks page) are real hrefs. On the gate, the
                 picker only ever shows through JavaScript, which fills the
                 cookie-authorised link in, so crawlers never follow a link
                 that answers 401 to them. --}}
            <a rel="nofollow" @if (isset($links[$format])) href="{{ $links[$format] }}" @else href="#" data-href="{{ $href($format) }}" @endif data-format="{{ $format }}"
               @class([
                   'inline-block rounded-full bg-text-primary px-5 py-2.5 text-[15px] font-semibold text-bg-primary no-underline hover:text-bg-primary hover:opacity-85' => $i === 0,
                   $secondary => $i > 0,
               ])>{{ $pdfOnly ? 'Download the PDF' : $labels[$format] }} &darr;</a>
        @endforeach
    </div>
</div>
