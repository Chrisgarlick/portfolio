{{--
    /unsubscribe/{lead}: one button, then done. UnsubscribeController.
    Never page-cached, never indexed.
--}}
@extends('layouts.base')

@section('head')
    <x-cms-seo title="Unsubscribe" description="Stop emails from chrisgarlick.com." path="/unsubscribe" :noindex="true" />
@endsection

@section('content')
    <section class="py-20 md:py-24">
        <div class="mx-auto max-w-[720px] px-5 md:px-8">
            @if ($state === 'confirm')
                <p class="mb-3 font-body text-xs font-medium tracking-widest text-accent uppercase">Unsubscribe</p>
                <h1 class="mb-4 font-display text-[36px] text-text-primary md:text-[48px]">Stop my emails?</h1>
                <p class="mb-10 max-w-[560px] text-[16px] leading-[1.75] text-text-secondary">
                    You won't get any more tips or other emails from chrisgarlick.com. Links you already have keep working.
                </p>
                <form method="POST" action="{{ $action }}">
                    <button type="submit"
                            class="inline-block border border-accent bg-accent px-5 py-3 font-body text-[14px] font-medium tracking-wider text-white uppercase transition-all duration-150 hover:border-accent-hover hover:bg-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            style="border-radius: 3px;">Unsubscribe</button>
                </form>
            @elseif ($state === 'done')
                <p class="mb-3 font-body text-xs font-medium tracking-widest text-accent uppercase">Unsubscribed</p>
                <h1 class="mb-4 font-display text-[36px] text-text-primary md:text-[48px]">You're unsubscribed</h1>
                <p class="mb-6 max-w-[560px] text-[16px] leading-[1.75] text-text-secondary">
                    You won't get any more emails from chrisgarlick.com unless you ask for something again. I keep a coded record of your address only so it stays that way.
                </p>
                <p class="max-w-[560px] text-[16px] leading-[1.75] text-text-secondary">
                    Want everything I hold about you deleted? Email <a href="mailto:hello@chrisgarlick.com" class="text-accent underline">hello@chrisgarlick.com</a>, or see the <a href="/privacy" class="text-accent underline">privacy policy</a>.
                </p>
            @else
                <p class="mb-3 font-body text-xs font-medium tracking-widest text-accent uppercase">Link not recognised</p>
                <h1 class="mb-4 font-display text-[36px] text-text-primary md:text-[48px]">This link doesn't work</h1>
                <p class="max-w-[560px] text-[16px] leading-[1.75] text-text-secondary">
                    It may have been cut short when it was copied. Use the link at the bottom of any email from me, or email <a href="mailto:hello@chrisgarlick.com" class="text-accent underline">hello@chrisgarlick.com</a> and I'll take you off the list.
                </p>
            @endif
        </div>
    </section>
@endsection
