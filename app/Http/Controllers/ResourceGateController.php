<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ResourceDelivery;
use App\Models\EmailSuppression;
use App\Models\ResourceDownload;
use App\Models\ResourceLead;
use App\Services\TypesetClient;
use App\Services\TypesetException;
use App\Support\GuideConsent;
use App\Support\LeadToken;
use Cg\Cms\Cache\CacheContext;
use Cg\Cms\Forms\FormGuard;
use Cg\Cms\Models\Entry;
use Cg\Cms\Models\FormSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Gated resources: an email for a download.
 *
 * Ported from /api/resources/request and /api/resources/:slug/download in
 * server.ts. Three steps:
 *
 *   1. request   the gate form posts an email; the lead is stored, the
 *                download link is emailed, and this device is remembered.
 *   2. thanks    the page behind the link: a format picker whose links are
 *                signed, so they work on any device for a week.
 *   3. download  a signed link, or this device's cookie, gets the file.
 *
 * The form works with or without JavaScript: the script posts JSON and
 * follows the redirect it's given; a plain form post gets a 303 to the same
 * thanks page, or a page saying what to fix.
 *
 * No session CSRF (the page is cached and has no session): FormGuard's
 * rotating token, the honeypot, the time-to-submit check and a per-IP limit,
 * plus a same-origin check on the Origin header a browser sends with a post.
 *
 * Marketing consent is separate from the download and never required for it
 * (PECR). A yes is stored with the wording's version, the time and the page
 * (App\Support\GuideConsent); it is never downgraded by a later unticked box,
 * only by unsubscribing.
 */
final class ResourceGateController extends Controller
{
    private const FORM = 'resource-gate';

    private const LINK_DAYS = 7;

    private const FORMATS = ['md', 'pdf', 'html', 'docx'];

    public function __construct(private readonly FormGuard $guard) {}

    public function request(Request $request, CacheContext $cache): JsonResponse|RedirectResponse|Response
    {
        $json = $request->expectsJson() || $request->isJson();

        if (! $this->sameOrigin($request)) {
            Log::info('Resource request rejected', ['reasons' => ['origin']]);

            return $json
                ? response()->json(['error' => 'Please use the form on chrisgarlick.com.'], 403)
                : $this->problem($cache, null, 'Please use the form on chrisgarlick.com.', 403);
        }

        $this->guard->recordAttempt($request, self::FORM);

        // A page served from the cache can be older than the guard's window,
        // and "stale" alone is not evidence of a bot (FormGuard says as much).
        // Rejecting a person quietly here would leave them on the gate with
        // nothing happening, so only the other reasons count.
        $rejections = array_values(array_diff($this->guard->check($request, self::FORM), ['stale']));

        $slug = trim((string) $request->input('slug'));
        $resource = preg_match('/^[a-z0-9-]+$/', $slug) === 1 ? $this->resource($slug) : null;

        if ($rejections !== []) {
            Log::info('Resource request rejected', ['reasons' => $rejections]);

            return $json
                ? response()->json(['ok' => true])
                : $this->problem($cache, $resource, null, 200);
        }

        $email = mb_strtolower(trim((string) $request->input('email')));

        if ($resource === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255) {
            $message = $resource === null ? 'That guide could not be found.' : 'Please enter a valid email address.';

            return $json
                ? response()->json(['error' => $message], 422)
                : $this->problem($cache, $resource, $message, 422);
        }

        $firstName = filled($request->input('firstName'))
            ? mb_substr(trim((string) $request->input('firstName')), 0, 100)
            : null;

        $consent = $request->boolean('marketingConsent');

        $lead = $this->upsertLead($email, $slug, $firstName, $consent, $this->pagePath($request, $resource));

        $thanks = URL::temporarySignedRoute('resources.thanks', now()->addDays(self::LINK_DAYS), [
            'slug' => $slug,
            'lead' => $lead->id,
        ]);

        $formats = self::formatsFor($resource);
        $download = URL::temporarySignedRoute('resources.download', now()->addDays(self::LINK_DAYS), [
            'slug' => $slug,
            'format' => $formats[0],
            'lead' => $lead->id,
        ]);

        // The guide is what they asked for, so it's sent even to an address
        // that unsubscribed before: suppression stops everything else.
        Mail::to($lead->email)->queue(new ResourceDelivery(
            $lead,
            $resource->title,
            $download,
            count($formats) > 1 ? $thanks : null,
            self::unsubscribeUrl($lead),
        ));

        // Mirrored so the lead appears under Submissions in the admin, which
        // is where every other enquiry is read. No email to Chris for each
        // one: a copy in a mailbox would outlive the 90 days the privacy
        // policy promises. No IP or user agent: the rate limit reads the
        // request, and nothing else needs them.
        FormSubmission::query()->create([
            'form' => self::FORM,
            'context' => $slug,
            'data' => [
                'email' => $lead->email,
                'firstName' => $firstName,
                'marketingConsent' => $consent,
                'consentWordingVersion' => $consent ? GuideConsent::VERSION : null,
                'resourceSlug' => $slug,
            ],
            'ip_hash' => null,
            'user_agent' => null,
            'referrer' => mb_substr((string) $request->headers->get('referer'), 0, 255) ?: null,
            'notified_at' => null,
        ]);

        $response = $json
            ? response()->json(['ok' => true, 'redirect' => $this->relative($thanks)])
            : redirect()->to($this->relative($thanks), 303);

        return $this->withLeadCookies($response, $lead->id);
    }

    public function thanks(Request $request, CacheContext $cache, string $slug): Response
    {
        // Personal, signed, and short-lived: never a candidate for the page
        // cache, whatever the query-string rule would have decided.
        $cache->doNotCache();

        $resource = $this->resource($slug) ?? throw new NotFoundHttpException;
        $leadId = (string) $request->query('lead');

        if (! $request->hasValidSignature() || ResourceLead::query()->whereKey($leadId)->doesntExist()) {
            return response()->view('resources.thanks', [
                'resource' => $resource,
                'expired' => true,
                'links' => [],
            ], 403);
        }

        $links = [];

        foreach (self::formatsFor($resource) as $format) {
            $links[$format] = URL::temporarySignedRoute('resources.download', now()->addDays(self::LINK_DAYS), [
                'slug' => $slug,
                'format' => $format,
                'lead' => $leadId,
            ]);
        }

        return $this->withLeadCookies(response()->view('resources.thanks', [
            'resource' => $resource,
            'expired' => false,
            'links' => $links,
        ]), $leadId);
    }

    public function download(Request $request, TypesetClient $typeset, CacheContext $cache, string $slug): SymfonyResponse
    {
        $format = mb_strtolower((string) $request->query('format', 'md'));

        $leadId = $request->hasValidSignature()
            ? (string) $request->query('lead')
            : LeadToken::verify($request->cookies->get(LeadToken::COOKIE));

        if ($leadId === null || $leadId === '' || ResourceLead::query()->whereKey($leadId)->doesntExist()) {
            // A person who opened an old or shared link gets the expired page
            // with a way to ask again; scripts still get JSON.
            if (! $request->wantsJson() && ($resource = $this->resource($slug)) !== null) {
                $cache->doNotCache();

                return response()->view('resources.thanks', ['resource' => $resource, 'expired' => true, 'links' => []], 401);
            }

            return response()->json(['error' => 'This download link has expired or is invalid. Request a new one.'], 401);
        }

        if (! in_array($format, self::FORMATS, true)) {
            return response()->json(['error' => 'Unknown format.'], 400);
        }

        if ($format === 'html') {
            return response()->json(['error' => 'HTML rendering is coming soon.'], 503);
        }

        $resource = $this->resource($slug);

        if ($resource === null) {
            return response()->json(['error' => 'Resource content not found.'], 404);
        }

        if (! in_array($format, self::formatsFor($resource), true)) {
            return response()->json(['error' => 'This resource is only available as a PDF.'], 404);
        }

        $headers = fn (string $type) => [
            'Content-Type' => $type,
            'Content-Disposition' => "attachment; filename=\"{$slug}.{$format}\"",
            'Cache-Control' => 'private, no-store',
        ];

        // A hand-authored DOCX wins over a rendered one. Kept under storage/,
        // not public/, so the only way to it is through this check.
        $authored = "private-resources/{$slug}/{$slug}.docx";

        if ($format === 'docx' && Storage::disk('local')->exists($authored)) {
            $this->logDownload($leadId, $slug, $format);

            return $this->withLeadCookies(
                new BinaryFileResponse(Storage::disk('local')->path($authored), 200, $headers(TypesetClient::MIME['docx'])),
                $leadId,
            );
        }

        $markdown = (string) $resource->value('markdown_body', '');
        $layout = (string) $resource->value('layout_json', '');

        if (trim($markdown) === '' && trim($layout) === '') {
            return response()->json(['error' => 'Resource content not found.'], 404);
        }

        if ($format === 'md') {
            // The markdown is the canonical source somebody can copy and edit,
            // so it is served even when a JSON layout drives the renders.
            if (trim($markdown) === '') {
                return response()->json(['error' => 'No markdown source for this resource.'], 404);
            }

            $this->logDownload($leadId, $slug, $format);

            return $this->withLeadCookies(response($markdown, 200, $headers('text/markdown; charset=utf-8')), $leadId);
        }

        try {
            $bytes = self::renderFor($typeset, $resource, $format);
        } catch (TypesetException $e) {
            return response()->json(['error' => $e->getMessage()], $e->status);
        }

        $this->logDownload($leadId, $slug, $format);

        return $this->withLeadCookies(response($bytes, 200, $headers(TypesetClient::MIME[$format])), $leadId);
    }

    /**
     * Render a resource the same way for a download and for the pre-render job,
     * so the job warms exactly the cache entry a download will look for.
     *
     * @throws TypesetException
     */
    public static function renderFor(TypesetClient $typeset, Entry $resource, string $format): string
    {
        $layout = (string) $resource->value('layout_json', '');
        $useJson = trim($layout) !== '';

        return $typeset->render(
            name: $resource->slug,
            content: $useJson ? $layout : (string) $resource->value('markdown_body', ''),
            format: $format,
            inputFormat: $useJson ? 'json' : 'markdown',
            client: filled($resource->value('typeset_client')) ? (string) $resource->value('typeset_client') : null,
        );
    }

    /**
     * The formats a resource is offered in, the first being the one the
     * email links to. A designed guide (pdf_only) is a PDF alone: its layout
     * doesn't survive as DOCX, and it has no markdown source.
     *
     * @return array<int, string>
     */
    public static function formatsFor(Entry $resource): array
    {
        return in_array($resource->value('pdf_only'), [true, 1, '1', 'yes'], true)
            ? ['pdf']
            : ['pdf', 'docx', 'md'];
    }

    /** A permanent, signed one-click unsubscribe link for a lead. */
    public static function unsubscribeUrl(ResourceLead $lead): string
    {
        return URL::signedRoute('unsubscribe', ['lead' => $lead->id]);
    }

    private function resource(string $slug): ?Entry
    {
        return Entry::query()->collection('resource')->published()->where('slug', $slug)->first();
    }

    /**
     * A browser sends Origin with a cross-site post; one from another site
     * is refused. Tools that send no Origin are left to FormGuard's checks.
     */
    private function sameOrigin(Request $request): bool
    {
        $origin = (string) $request->headers->get('Origin');

        if ($origin === '') {
            return true;
        }

        $host = parse_url($origin, PHP_URL_HOST);
        $allowed = array_filter([$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]);

        return is_string($host) && in_array(mb_strtolower($host), array_map(mb_strtolower(...), $allowed), true);
    }

    /** The path of the page the form was on, for the consent record. */
    private function pagePath(Request $request, Entry $resource): string
    {
        $referer = (string) $request->headers->get('referer');
        $path = $referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()
            ? (string) parse_url($referer, PHP_URL_PATH)
            : '';

        return mb_substr($path !== '' ? $path : $resource->url(), 0, 255);
    }

    /**
     * One row per email. The name fills a gap but never overwrites, and
     * marketing consent is never downgraded: ticking the box once and leaving
     * it unticked next time is not a withdrawal. A new yes after an
     * unsubscribe is a fresh consent, and lifts the suppression.
     */
    private function upsertLead(string $email, string $slug, ?string $firstName, bool $consent, string $page): ResourceLead
    {
        return DB::transaction(function () use ($email, $slug, $firstName, $consent, $page): ResourceLead {
            $lead = ResourceLead::query()->where('email', $email)->lockForUpdate()->first()
                ?? new ResourceLead(['email' => $email, 'source_slug' => $slug, 'marketing_consent' => false]);

            if (blank($lead->first_name) && $firstName !== null) {
                $lead->first_name = $firstName;
            }

            if ($consent && ! $lead->marketing_consent) {
                $lead->marketing_consent = true;
                $lead->consent_wording_version = GuideConsent::VERSION;
                $lead->consented_at = now();
                $lead->consent_page = $page;
                $lead->unsubscribed_at = null;
                EmailSuppression::lift($email);
            }

            $lead->last_requested_at = now();
            $lead->save();

            return $lead;
        });
    }

    private function logDownload(string $leadId, string $slug, string $format): void
    {
        ResourceDownload::query()->create([
            'lead_id' => $leadId,
            'resource_slug' => $slug,
            'format' => $format,
        ]);
    }

    /** For a plain form post: what to fix, or (for a bot) a neutral page. */
    private function problem(CacheContext $cache, ?Entry $resource, ?string $message, int $status): Response
    {
        $cache->doNotCache();

        return response()->view('resources.request-problem', ['resource' => $resource, 'message' => $message], $status);
    }

    /**
     * Remember this device: an HttpOnly token for the download endpoint, and
     * a readable flag that tells the resource page to show the picker.
     *
     * @template T of SymfonyResponse
     *
     * @param  T  $response
     * @return T
     */
    private function withLeadCookies(SymfonyResponse $response, string $leadId): SymfonyResponse
    {
        $secure = str_starts_with((string) config('app.url'), 'https://');
        $expires = now()->addDays(LeadToken::TTL_DAYS);

        $response->headers->setCookie(new Cookie(LeadToken::COOKIE, LeadToken::sign($leadId), $expires, '/', null, $secure, true, false, Cookie::SAMESITE_LAX));
        $response->headers->setCookie(new Cookie(LeadToken::FLAG_COOKIE, '1', $expires, '/', null, $secure, false, false, Cookie::SAMESITE_LAX));

        return $response;
    }

    /** A signed URL as a path and query, for the script to navigate to. */
    private function relative(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
