{{--
    The email form for a free download, and the download link that replaces
    it once this device has given an email. Used on a resource's page and on
    an article that carries a download.

    The page is served from the page cache, identical for everyone, so the
    swap happens in resources/js/site/resource-gate.js from the cg_lead_flag
    cookie, and the picker's plain links are authorised by the HttpOnly
    cg_lead cookie. One per page: the script finds it by id.

    Works without JavaScript: the form posts to /api/resources/request and
    the browser follows the 303 to the download page.

    No CSRF token: the page has no session. FormGuard's rotating token, the
    timing check and the honeypot do that job, plus a same-origin check and
    a per-IP limit.

    Consent (PECR): the box is separate, unticked and optional, and the guide
    is sent either way. Its words are App\Support\GuideConsent::BOX, whose
    version is stored with every yes. Change the words there, not here.
--}}
@props(['resource', 'heading' => null])

@php
    $formats = App\Http\Controllers\ResourceGateController::formatsFor($resource);
    $summary = (string) $resource->value('summary', '');
    $guardFields = app(Cg\Cms\Forms\FormGuard::class)->hiddenFields('resource-gate');
    $field = 'w-full rounded-md border border-[var(--color-field-border)] bg-bg-primary px-3.5 py-2.5 text-[16px] text-text-primary placeholder:text-text-tertiary focus:border-accent focus:outline-2 focus:outline-offset-2 focus:outline-accent';
    $label = 'mb-1.5 block text-[14px] font-medium text-text-secondary';
    $id = 'rg-'.$resource->slug;
@endphp

<section {{ $attributes->merge(['class' => 'rounded-[10px] border border-border bg-bg-surface p-7 md:p-9']) }} aria-labelledby="{{ $id }}-title">
    <div id="gate-container">
        <div id="resource-gate" data-slug="{{ $resource->slug }}" class="grid gap-8 md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            <div>
                <span class="mb-4 block h-1 w-10 rounded-full bg-accent" aria-hidden="true"></span>
                <p class="text-[13px] font-semibold tracking-[0.08em] text-accent uppercase">Free download</p>
                <h2 id="{{ $id }}-title" class="mt-3 font-display text-[32px] leading-[1.05] md:text-[38px]">{{ $heading ?? $resource->title }}</h2>
                @if ($summary !== '' && $heading === null)
                    <p class="mt-4 text-[16px] leading-[1.6] text-text-secondary">{{ $summary }}</p>
                    @if (filled($resource->value('answer')))
                        <p class="mt-3 text-[16px]"><a href="{{ $resource->url() }}" class="text-accent underline">See what's in {{ mb_strtolower(mb_substr($resource->title, 0, 1)).mb_substr($resource->title, 1) }}</a></p>
                    @endif
                @endif
                <p class="mt-4 text-[16px] leading-[1.6] text-text-secondary">
                    Enter your email and I'll send you the {{ $formats === ['pdf'] ? 'PDF' : 'download link' }}. It arrives from hello@chrisgarlick.com.
                </p>
            </div>

            <form id="resource-form" class="space-y-5" action="/api/resources/request" method="POST">
                <input type="hidden" name="slug" value="{{ $resource->slug }}">
                @foreach ($guardFields as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <div class="hp" aria-hidden="true">
                    <label for="{{ $id }}-hp">Website</label>
                    <input type="text" id="{{ $id }}-hp" name="{{ Cg\Cms\Forms\FormGuard::HONEYPOT }}" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label for="{{ $id }}-email" class="{{ $label }}">Email</label>
                    <input type="email" id="{{ $id }}-email" name="email" required autocomplete="email" placeholder="you@company.co.uk" class="{{ $field }}">
                </div>

                <div>
                    <label for="{{ $id }}-name" class="{{ $label }}">First name <span class="text-text-tertiary">(optional)</span></label>
                    <input type="text" id="{{ $id }}-name" name="firstName" autocomplete="given-name" maxlength="100" class="{{ $field }}">
                </div>

                <div class="flex items-start gap-3">
                    <input type="checkbox" id="{{ $id }}-consent" name="marketingConsent" value="1" class="mt-1 h-5 w-5 shrink-0 cursor-pointer accent-accent">
                    <label for="{{ $id }}-consent" class="cursor-pointer text-[15px] leading-[1.55] text-text-secondary">
                        {{ App\Support\GuideConsent::BOX }} <span class="text-text-tertiary">(optional)</span>
                    </label>
                </div>

                <button type="submit" class="inline-block min-h-11 rounded-full bg-text-primary px-6 py-3 text-[16px] font-semibold text-bg-primary transition-opacity hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:cursor-not-allowed disabled:opacity-60">
                    <span data-state="idle">Email me the guide &rarr;</span>
                    <span data-state="loading" class="hidden">Sending&hellip;</span>
                </button>

                <p id="rg-error" class="hidden text-[15px] text-red-700" role="alert"></p>

                <p class="text-[14px] leading-[1.6] text-text-secondary">
                    You get the guide whether or not you tick the box. I use your email to send it, and without the box ticked I delete it after 90 days. More in the <a href="/privacy" class="text-text-secondary underline hover:text-text-primary">privacy policy</a>.
                </p>
            </form>
        </div>
    </div>

    <div id="picker-container" class="hidden">
        <x-site.format-picker :slug="$resource->slug" :formats="$formats" />
    </div>
</section>
