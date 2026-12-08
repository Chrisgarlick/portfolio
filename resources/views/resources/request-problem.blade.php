{{--
    The answer to a plain form post (no JavaScript) that couldn't go through:
    what to fix, with a way back. A post that tripped the spam checks gets
    the neutral version ($message null), as the JSON path does.
--}}
@extends('layouts.base')

@section('head')
    <x-cms-seo title="Free guide" description="Request a free guide from chrisgarlick.com." path="/resources" :noindex="true" />
@endsection

@section('content')
    <section class="py-20 md:py-24">
        <div class="mx-auto max-w-[720px] px-5 md:px-8">
            @if ($message)
                <p class="mb-3 font-body text-xs font-medium tracking-widest text-accent uppercase">Nearly there</p>
                <h1 class="mb-4 font-display text-[36px] text-text-primary md:text-[48px]">One thing to fix</h1>
                <p class="mb-10 max-w-[560px] text-[16px] leading-[1.75] text-text-secondary" role="alert">{{ $message }}</p>
            @else
                <p class="mb-3 font-body text-xs font-medium tracking-widest text-accent uppercase">Thanks</p>
                <h1 class="mb-4 font-display text-[36px] text-text-primary md:text-[48px]">Check your inbox</h1>
                <p class="mb-10 max-w-[560px] text-[16px] leading-[1.75] text-text-secondary">
                    If nothing arrives in a few minutes, go back and try again, or email <a href="mailto:hello@chrisgarlick.com" class="text-accent underline">hello@chrisgarlick.com</a>.
                </p>
            @endif
            <a href="{{ $resource?->url() ?? '/' }}"
               class="inline-block border border-accent bg-accent px-5 py-3 font-body text-[14px] font-medium tracking-wider text-white uppercase no-underline transition-all duration-150 hover:border-accent-hover hover:bg-accent-hover"
               style="border-radius: 3px;">&larr; Back to the form</a>
        </div>
    </section>
@endsection
