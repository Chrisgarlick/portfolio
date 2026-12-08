<?php

declare(strict_types=1);

use App\Http\Controllers\ResourceGateController;
use App\Mail\ResourceDelivery;
use App\Models\EmailSuppression;
use App\Models\OutboundEmail;
use App\Models\ResourceDownload;
use App\Models\ResourceLead;
use App\Support\GuideConsent;
use Cg\Cms\Forms\FormGuard;
use Cg\Cms\Lint\Linter;
use Cg\Cms\Models\Entry;
use Cg\Cms\Models\FormSubmission;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Mailer\Exception\TransportException;

uses(RefreshDatabase::class);

/*
|------------------------------------------------------------------------------
| The guide sign-up (the website rebuild checklist)
|------------------------------------------------------------------------------
|
| The redesign board's email sign-up card: a separate, unticked, optional box
| (PECR), consent stored as proof, the guide sent either way from hello@
| through Microsoft Graph, a one-click unsubscribe with a suppression record,
| and leads without consent deleted 90 days after the guide was sent.
|
*/

beforeEach(function (): void {
    Storage::fake('local');
    config(['services.typeset.key' => 'test-key', 'cg-cms.site.contact_email' => 'chris@example.com']);
});

function guide(array $data = []): Entry
{
    Http::fake(['*/api/render' => Http::response('%PDF-1.7 guide', 200)]);

    return Linter::without(fn () => Entry::query()->create([
        'collection' => 'resource',
        'slug' => 'website-rebuild-checklist',
        'title' => 'The website rebuild checklist',
        'status' => 'published',
        'data' => [
            'display_title' => 'The website *rebuild checklist*',
            'summary' => 'A free, printable website rebuild checklist.',
            'answer' => 'A website rebuild checklist covers five stages. This free guide is that checklist.',
            'description' => "- **The checklist:** 28 checks in five stages.\n- **Rescue or rebuild.**",
            'layout_json' => '{"schema":2,"pages":[]}',
            'markdown_body' => '',
            'typeset_client' => 'chris-garlick',
            'pdf_only' => true,
            'preview_image' => '/images/resources/website-rebuild-checklist/checklist-page.webp',
            'preview_alt' => 'Page 2 of the guide.',
            ...$data,
        ],
    ]));
}

/** The form as a browser posts it: JSON from the script, or a plain form post. */
function askForGuide(array $overrides = [], bool $json = true, array $headers = []): TestResponse
{
    $guard = app(FormGuard::class)->hiddenFields('resource-gate');
    $guard[FormGuard::TIMESTAMP] = (string) (time() - 30);

    $data = [
        ...$guard,
        'slug' => 'website-rebuild-checklist',
        'email' => 'owner@example.co.uk',
        'firstName' => 'Sam',
        ...$overrides,
    ];

    $headers = ['Referer' => 'http://localhost/resources/website-rebuild-checklist', ...$headers];

    return $json
        ? test()->postJson('/api/resources/request', $data, $headers)
        : test()->post('/api/resources/request', $data, $headers);
}

/*
| The page
*/

it('shows the answer passage, what is inside, a real page of the PDF and the form with the box unticked', function (): void {
    guide();

    $html = $this->get('/resources/website-rebuild-checklist')->assertOk()->getContent();

    expect($html)->toContain('A website rebuild checklist covers five stages.')
        ->toContain("What's inside")
        ->toContain('checklist-page.webp')
        ->toContain('name="email"')
        ->toContain('name="firstName"')
        ->toContain(e(GuideConsent::BOX))
        ->toContain('href="/privacy"')
        ->toContain('name="'.FormGuard::HONEYPOT.'"')
        ->toContain('action="/api/resources/request"');

    // The box is never ticked for them.
    expect(preg_match('/<input[^>]*name="marketingConsent"[^>]*>/', $html, $box))->toBe(1)
        ->and($box[0])->not->toContain('checked');
});

/*
| Consent
*/

it('sends the guide without the box ticked, and records no consent', function (): void {
    Mail::fake();
    guide();

    askForGuide()->assertOk();

    $lead = ResourceLead::query()->sole();

    expect($lead->marketing_consent)->toBeFalse()
        ->and($lead->consent_wording_version)->toBeNull()
        ->and($lead->consented_at)->toBeNull();

    Mail::assertQueued(ResourceDelivery::class);
});

it('stores a yes as proof: the wording version, when, and the page', function (): void {
    Mail::fake();
    guide();
    $this->freezeTime();

    askForGuide(['marketingConsent' => true])->assertOk();

    $lead = ResourceLead::query()->sole();

    expect($lead->marketing_consent)->toBeTrue()
        ->and($lead->consent_wording_version)->toBe(GuideConsent::VERSION)
        ->and($lead->consented_at->toIso8601String())->toBe(now()->toIso8601String())
        ->and($lead->consent_page)->toBe('/resources/website-rebuild-checklist')
        ->and(GuideConsent::HISTORY[GuideConsent::VERSION])->toBe(GuideConsent::BOX);
});

it('treats a new yes after an unsubscribe as fresh consent and lifts the suppression', function (): void {
    Mail::fake();
    guide();
    $lead = ResourceLead::query()->create(['email' => 'owner@example.co.uk', 'unsubscribed_at' => now()->subDay()]);
    EmailSuppression::suppress($lead->email, 'unsubscribed');

    askForGuide(['marketingConsent' => true])->assertOk();

    expect($lead->fresh()->marketing_consent)->toBeTrue()
        ->and($lead->fresh()->unsubscribed_at)->toBeNull()
        ->and(EmailSuppression::isSuppressed('owner@example.co.uk'))->toBeFalse();
});

/*
| The form without JavaScript, and the guards
*/

it('answers a plain form post with a 303 to the download page', function (): void {
    Mail::fake();
    guide();

    $response = askForGuide(['marketingConsent' => '1'], json: false)->assertStatus(303);

    expect($response->headers->get('Location'))->toContain('/resources/website-rebuild-checklist/thanks?');
    expect(ResourceLead::query()->sole()->marketing_consent)->toBeTrue();

    $this->get($response->headers->get('Location'))->assertOk()->assertSee('Download the PDF')->assertDontSee('DOCX');
});

it('shows a plain form post what to fix', function (): void {
    guide();

    askForGuide(['email' => 'not-an-email'], json: false)
        ->assertStatus(422)
        ->assertSee('Please enter a valid email address.');

    expect(ResourceLead::query()->count())->toBe(0);
});

it('refuses a post from another site', function (): void {
    Mail::fake();
    guide();

    askForGuide(headers: ['Origin' => 'https://evil.example'])->assertForbidden();

    expect(ResourceLead::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rate limits requests from one address', function (): void {
    Mail::fake();
    guide();

    foreach (range(1, 5) as $i) {
        askForGuide(['email' => "owner{$i}@example.co.uk"])->assertOk();
    }

    askForGuide(['email' => 'owner6@example.co.uk'])->assertStatus(429);

    expect(ResourceLead::query()->count())->toBeLessThanOrEqual(5);
});

/*
| The email
*/

it('emails the signed PDF link, the question and an unsubscribe link, replying to hello@, with no sent copy kept', function (): void {
    config(['mail.from.address' => 'hello@chrisgarlick.com', 'mail.from.name' => 'Chris Garlick']);
    Mail::fake();
    guide();

    askForGuide()->assertOk();

    Mail::assertQueued(ResourceDelivery::class, function (ResourceDelivery $mail): bool {
        $html = $mail->render();

        expect($mail->url)->toContain('/api/resources/website-rebuild-checklist/download?')
            ->toContain('format=pdf')
            ->toContain('signature=')
            ->toContain('expires=')
            ->and($mail->formatsUrl)->toBeNull()
            ->and($html)->toContain('What are you working on right now?')
            ->toContain('Download the PDF')
            ->toContain(e($mail->unsubscribeUrl))
            ->and($mail->hasReplyTo('hello@chrisgarlick.com'))->toBeTrue()
            ->and($mail->headers()->text)->toMatchArray(['X-CG-Sent-Copy' => 'no']);

        return true;
    });
});

it('serves the PDF from the emailed link and offers no other format', function (): void {
    guide();
    $lead = ResourceLead::query()->create(['email' => 'owner@example.co.uk']);

    $pdf = URL::temporarySignedRoute('resources.download', now()->addDays(7), ['slug' => 'website-rebuild-checklist', 'format' => 'pdf', 'lead' => $lead->id]);
    $docx = URL::temporarySignedRoute('resources.download', now()->addDays(7), ['slug' => 'website-rebuild-checklist', 'format' => 'docx', 'lead' => $lead->id]);

    expect($this->get($pdf)->assertOk()->getContent())->toBe('%PDF-1.7 guide');
    $this->get($docx)->assertNotFound();

    Http::assertSent(fn (HttpRequest $request) => $request['client'] === 'chris-garlick' && $request['input_format'] === 'json');
});

/*
| Unsubscribe
*/

it('shows a button on opening the link and changes nothing until it is pressed', function (): void {
    $lead = ResourceLead::query()->create(['email' => 'owner@example.co.uk', 'marketing_consent' => true]);
    $url = ResourceGateController::unsubscribeUrl($lead);

    $this->get($url)->assertOk()->assertSee('Stop my emails?')->assertHeaderMissing('X-CG-Cache');

    expect($lead->fresh()->marketing_consent)->toBeTrue()
        ->and(EmailSuppression::query()->count())->toBe(0);

    $this->post($url)->assertOk()->assertSee("You're unsubscribed", false);

    $lead->refresh();
    expect($lead->marketing_consent)->toBeFalse()
        ->and($lead->unsubscribed_at)->not->toBeNull()
        ->and(EmailSuppression::isSuppressed('owner@example.co.uk'))->toBeTrue()
        ->and(EmailSuppression::query()->value('email_hash'))->not->toContain('owner');

    // Twice is fine, and a lead already deleted still gets "done".
    $this->post($url)->assertOk();
    $lead->delete();
    $this->get($url)->assertOk()->assertSee("You're unsubscribed", false);
});

it('refuses an unsigned or tampered unsubscribe link', function (): void {
    $lead = ResourceLead::query()->create(['email' => 'owner@example.co.uk', 'marketing_consent' => true]);

    $this->get('/unsubscribe/'.$lead->id)->assertForbidden();
    $this->post('/unsubscribe/'.$lead->id.'?signature=nope')->assertForbidden();

    expect($lead->fresh()->marketing_consent)->toBeTrue();
});

/*
| The 90-day deletion
*/

it('deletes leads without consent 90 days after the guide was sent, keeping download counts', function (): void {
    $old = ResourceLead::query()->create(['email' => 'old@example.co.uk', 'last_requested_at' => now()->subDays(91)]);
    $recent = ResourceLead::query()->create(['email' => 'recent@example.co.uk', 'last_requested_at' => now()->subDays(89)]);
    $consented = ResourceLead::query()->create(['email' => 'yes@example.co.uk', 'marketing_consent' => true, 'last_requested_at' => now()->subDays(400)]);

    ResourceDownload::query()->create(['lead_id' => $old->id, 'resource_slug' => 'website-rebuild-checklist', 'format' => 'pdf']);
    FormSubmission::query()->create(['form' => 'resource-gate', 'context' => 'website-rebuild-checklist', 'data' => ['email' => 'old@example.co.uk']]);
    FormSubmission::query()->create(['form' => 'resource-gate', 'context' => 'website-rebuild-checklist', 'data' => ['email' => 'recent@example.co.uk']]);
    OutboundEmail::query()->create(['to_email' => 'old@example.co.uk', 'subject' => 'Your guide', 'template' => 'resource_delivery']);

    $this->artisan('gdpr:sweep', ['--dry-run' => true])->assertSuccessful();
    expect(ResourceLead::query()->count())->toBe(3);

    $this->artisan('gdpr:sweep')->assertSuccessful();

    expect(ResourceLead::query()->pluck('email')->sort()->values()->all())->toBe(['recent@example.co.uk', 'yes@example.co.uk'])
        ->and(FormSubmission::query()->where('form', 'resource-gate')->count())->toBe(1)
        ->and(OutboundEmail::query()->where('to_email', 'old@example.co.uk')->count())->toBe(0)
        ->and(ResourceDownload::query()->sole()->lead_id)->toBeNull();
});

it('runs the sweep every day', function (): void {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'gdpr:sweep'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('15 3 * * *');
});

/*
| Sending through Microsoft Graph (faked)
*/

function useGraph(): void
{
    config([
        'mail.default' => 'graph',
        'mail.from.address' => 'hello@chrisgarlick.com',
        'mail.from.name' => 'Chris Garlick',
        'mail.mailers.graph' => [
            'transport' => 'graph',
            'tenant_id' => 'tenant-1',
            'client_id' => 'client-1',
            'client_secret' => 'secret-1',
            'sender' => 'hello@chrisgarlick.com',
            'save_to_sent_items' => true,
        ],
    ]);
    Mail::purge('graph');
    Cache::flush();
}

function graphGuideEmail(): ResourceDelivery
{
    $lead = ResourceLead::query()->firstOrCreate(['email' => 'owner@example.co.uk'], ['first_name' => 'Sam']);

    return new ResourceDelivery($lead, 'The website rebuild checklist', 'https://chrisgarlick.com/api/x', null, 'https://chrisgarlick.com/unsubscribe/x');
}

it('sends through Graph as hello@ with a client credentials token, cached between sends', function (): void {
    useGraph();
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'token-1', 'expires_in' => 3599]),
        'graph.microsoft.com/*' => Http::response(null, 202),
    ]);

    Mail::to('owner@example.co.uk')->sendNow(graphGuideEmail());
    Mail::to('owner@example.co.uk')->sendNow(graphGuideEmail());

    Http::assertSentCount(3);

    Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'login.microsoftonline.com/tenant-1/oauth2/v2.0/token')
        && $request['grant_type'] === 'client_credentials'
        && $request['scope'] === 'https://graph.microsoft.com/.default'
        && $request['client_id'] === 'client-1');

    Http::assertSent(function (HttpRequest $request): bool {
        if (! str_contains($request->url(), 'graph.microsoft.com')) {
            return false;
        }

        $message = $request['message'];
        $headers = collect($message['internetMessageHeaders'])->pluck('value', 'name');

        return $request->url() === 'https://graph.microsoft.com/v1.0/users/hello%40chrisgarlick.com/sendMail'
            && $request->hasHeader('Authorization', 'Bearer token-1')
            && $message['subject'] === 'Your guide: The website rebuild checklist'
            && $message['body']['contentType'] === 'HTML'
            && str_contains($message['body']['content'], 'What are you working on right now?')
            && $message['toRecipients'][0]['emailAddress']['address'] === 'owner@example.co.uk'
            && $message['replyTo'][0]['emailAddress']['address'] === 'hello@chrisgarlick.com'
            && $headers['X-CG-Template'] === 'resource_delivery'
            && collect($message['internetMessageHeaders'])->every(fn (array $h): bool => str_starts_with(strtolower($h['name']), 'x-'))
            && $request['saveToSentItems'] === false;
    });

    expect(OutboundEmail::query()->where('template', 'resource_delivery')->count())->toBe(2);
});

it('fetches a fresh token once when Graph says the old one is no good', function (): void {
    useGraph();
    Http::fakeSequence('login.microsoftonline.com/*')
        ->push(['access_token' => 'stale', 'expires_in' => 3599])
        ->push(['access_token' => 'fresh', 'expires_in' => 3599]);
    Http::fakeSequence('graph.microsoft.com/*')
        ->push(['error' => ['code' => 'InvalidAuthenticationToken']], 401)
        ->push(null, 202);

    Mail::to('owner@example.co.uk')->sendNow(graphGuideEmail());

    Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'sendMail') && $request->hasHeader('Authorization', 'Bearer fresh'));
});

it('fails loudly, and logs nothing as sent, when Graph refuses', function (): void {
    useGraph();
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'token-1', 'expires_in' => 3599]),
        'graph.microsoft.com/*' => Http::response(['error' => ['code' => 'ErrorAccessDenied', 'message' => 'Access is denied.']], 403),
    ]);

    expect(fn () => Mail::to('owner@example.co.uk')->sendNow(graphGuideEmail()))
        ->toThrow(TransportException::class, 'ErrorAccessDenied');

    expect(OutboundEmail::query()->count())->toBe(0);
});
