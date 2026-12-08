{{--
    /resources: the free guides, in the Nightfolio night shell (a short page,
    like the guide pages themselves): the kit home page's masthead and footer,
    kit's hero, then a card per guide (a real page of the PDF, the title, its
    summary and "Get the free guide"), then a call to action.

    Every published resource with an answer passage is a guide
    (ResourceController::index), so a new guide appears here once its file in
    database/content/resources is installed; nothing here changes. Without a
    kit home page ($chrome null) the layout's own masthead and footer stand.
--}}
@extends('layouts.base')

@php
    $kitMode = 'night';
    $domain = rtrim((string) config('cg-cms.site.domain', 'https://chrisgarlick.com'), '/');
    $italic = fn (string $text): string => preg_replace('/\*(.+?)\*/', '<em>$1</em>', e($text));
@endphp

@section('head')
    <x-cms-seo
        title="Free website guides and checklists"
        description="Free, printable guides and checklists from my own projects, starting with the website rebuild checklist: 28 checks from the first backup to the weeks after launch."
        :json-ld="[
            [
                '@type' => 'CollectionPage',
                'name' => 'Free guides',
                'description' => 'Free, printable guides and checklists by Chris Garlick.',
                'url' => $domain.'/resources',
                'inLanguage' => 'en-GB',
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => collect($guides)->values()->map(fn (array $guide, int $i): array => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => $guide['title'],
                        'url' => $domain.$guide['url'],
                    ])->all(),
                ],
            ],
        ]"
    />
@endsection

@if ($chrome !== null)
    @section('kit-top', \App\Content\KitPage::render($chrome['header']))
    @section('kit-bottom', \App\Content\KitPage::render($chrome['footer']))
@endif

@section('content')
    @include('kit-blocks::hero', ['data' => [
        'variant' => 'text',
        'eyebrow' => 'Free guides · printable PDFs',
        'title' => "FREE\n*guides.*",
        'title_size' => 'large',
        'heading_level' => '1',
        'lede' => 'Printable guides and checklists from my own projects, free to download. Each one is a PDF, sent to your inbox.',
    ]])

    <section class="kit-guides" aria-label="The guides">
        <div class="kit-container">
            @if ($guides !== [])
                <ul class="kit-guides-list" role="list">
                    @foreach ($guides as $guide)
                        <li class="kit-guide-card">
                            @if ($guide['preview'] !== '')
                                @php
                                    $small = preg_replace('/\.webp$/', '-720w.webp', $guide['preview']);
                                    $file = public_path(ltrim($small, '/'));
                                    $size = is_file($file) ? getimagesize($file) : null;
                                @endphp
                                <div class="kit-guide-media">
                                    <img src="{{ $size ? $small : $guide['preview'] }}"
                                         alt="{{ $guide['preview_alt'] }}" @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif decoding="async">
                                </div>
                            @endif
                            <div class="kit-guide-copy">
                                <p class="kit-guide-eyebrow">Free guide · PDF</p>
                                <h2 class="kit-guide-title"><a class="kit-guide-link" href="{{ $guide['url'] }}">{!! $italic($guide['display_title']) !!}</a></h2>
                                @if ($guide['summary'] !== '')
                                    <p class="kit-guide-summary">{{ $guide['summary'] }}</p>
                                @endif
                                <span class="kit-button" data-variant="primary" aria-hidden="true">Get the free guide</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="kit-guides-empty">The first guide is on its way.</p>
            @endif
        </div>
    </section>

    @include('kit-blocks::cta', ['data' => [
        'title' => "CHECK A PAGE\n*for free.*",
        'heading_level' => '2',
        'lede' => 'The free site audit gives any page quick scores for SEO, accessibility and performance, and hands over to Kritano for the full audit.',
        'action_label' => 'Check my site',
        'action_url' => '/tools/site-audit',
    ]])
@endsection
