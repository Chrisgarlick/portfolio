{{--
    A free guide in the Nightfolio day layout: the kit home page's masthead
    and footer, kit's hero with the two-sentence answer passage under the
    title, what's inside beside a real page of the PDF, then the form
    (x-site.resource-download).

    Used for a resource with an answer passage (ResourceController::show);
    the older resources keep resources/show.blade.php. Without a kit home
    page ($chrome null) the layout's own masthead and footer stand.
--}}
@extends('layouts.base')

@php
    $kitMode = 'night'; // a short landing page: Nightfolio's dark shell (articles stay day for long reading)
    $answer = trim((string) $resource->value('answer', ''));
    $summary = (string) $resource->value('summary', '');
    $preview = (string) $resource->value('preview_image', '');
    $previewAlt = (string) $resource->value('preview_alt', '');
    $previewSmall = $preview !== '' ? preg_replace('/\.webp$/', '-720w.webp', $preview) : '';
    $size = $preview !== '' && is_file(public_path(ltrim($preview, '/'))) ? getimagesize(public_path(ltrim($preview, '/'))) : null;
    $inside = $resource->html('description');
    $title = (string) ($resource->value('display_title') ?: $resource->title);
@endphp

@section('head')
    <x-cms-seo :entry="$resource" :json-ld="[array_filter([
        '@type' => 'DigitalDocument',
        'name' => $resource->title,
        'headline' => $resource->title,
        'description' => $summary,
        'url' => 'https://chrisgarlick.com'.$resource->url(),
        'inLanguage' => 'en-GB',
        'isAccessibleForFree' => true,
        'encodingFormat' => 'application/pdf',
        'author' => ['@type' => 'Person', 'name' => 'Chris Garlick', 'url' => 'https://chrisgarlick.com/about'],
        'datePublished' => $resource->created_at?->toIso8601String(),
        'dateModified' => $resource->updated_at?->toIso8601String(),
    ], fn ($value) => $value !== null && $value !== '')]" />
@endsection

@if ($chrome !== null)
    @section('kit-top', \App\Content\KitPage::render($chrome['header']))
    @section('kit-bottom', \App\Content\KitPage::render($chrome['footer']))
@endif

@section('content')
    <article class="kit-article kit-resource">
        <div class="kit-article-opener">
            @include('kit-blocks::hero', ['data' => [
                'variant' => 'text',
                'eyebrow' => 'Free guide · PDF',
                'title' => $title,
                'title_size' => 'normal',
                'heading_level' => '1',
                'lede' => '',
            ]])
            <div class="kit-container">
                <p class="kit-hero-lede kit-article-answer">{{ $answer }}</p>
                <p class="kit-resource-jump"><a class="kit-button" data-variant="primary" href="#get-the-guide">Get the free guide</a></p>
            </div>
        </div>

        <section class="kit-resource-inside" aria-labelledby="whats-inside">
            <div class="kit-container kit-resource-grid">
                <div class="kit-resource-copy">
                    <h2 id="whats-inside" class="kit-resource-heading">What's inside</h2>
                    @if ($inside !== '')
                        @once
                            @push('kit-styles')
                                <link rel="stylesheet" href="{{ kit_cgcms_asset('sections/prose/style.css') }}">
                            @endpush
                        @endonce
                        <div class="kit-prose">{!! $inside !!}</div>
                    @endif
                </div>
                @if ($preview !== '')
                    <figure class="kit-resource-preview">
                        <img src="{{ $preview }}"
                             srcset="{{ $previewSmall }} 720w, {{ $preview }} {{ $size[0] ?? 1200 }}w"
                             sizes="(min-width: 64rem) 28rem, 100vw"
                             @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif
                             alt="{{ $previewAlt }}" loading="lazy" decoding="async">
                        <figcaption>A page from the guide, as it prints.</figcaption>
                    </figure>
                @endif
            </div>
        </section>

        <div id="get-the-guide" class="kit-container kit-article-download">
            <x-site.resource-download :resource="$resource" heading="Get the free guide" data-mode="day" />
        </div>

        <div class="kit-container">
            <aside class="kit-article-author" aria-label="About the author">
                <div>
                    <p class="kit-article-author-name">Chris Garlick</p>
                    <p class="kit-article-author-text">I'm a web developer in the North East, working with businesses across the UK. I rebuilt this site on Laravel and <a href="/work/cg-cms">cg-cms</a>, the CMS I built, and kept all 79 of its URLs working. I also built <a href="/work/kritano-website-audits">Kritano</a>, which audits a site before I change it.</p>
                    <p class="kit-article-author-links"><a href="/about">More about me</a><a href="/how-i-work">How I work</a><a href="/resources">All free guides</a></p>
                </div>
            </aside>
        </div>
    </article>
@endsection
