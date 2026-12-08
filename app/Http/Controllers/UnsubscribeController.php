<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\EmailSuppression;
use App\Models\ResourceLead;
use Cg\Cms\Cache\CacheContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Unsubscribe from the site's emails: /unsubscribe/{lead}, a signed link with
 * no expiry, in every email a lead is sent.
 *
 * Opening the link shows one button; the POST does it. Mail scanners and link
 * previewers fetch every URL in an email, so a GET never changes anything.
 * The POST is also what a mail client's one-click unsubscribe sends (RFC
 * 8058), should a mailing service with List-Unsubscribe headers be used later
 * (Graph, which sends the site's mail, can't set them).
 *
 * Unsubscribing clears marketing consent, stamps unsubscribed_at, and keeps a
 * suppression record (a hash of the address) that outlives the lead. The
 * lead itself then goes 90 days after the guide was last sent, like any lead
 * without consent. A link for a lead already deleted still says it's done:
 * there's nothing left to send to.
 */
final class UnsubscribeController extends Controller
{
    public function show(Request $request, CacheContext $cache, string $lead): Response
    {
        $cache->doNotCache();

        if (! $request->hasValidSignature()) {
            return response()->view('unsubscribe', ['state' => 'invalid', 'action' => null], 403);
        }

        $found = ResourceLead::query()->find($lead);

        return response()->view('unsubscribe', [
            'state' => $found === null || $found->unsubscribed_at !== null ? 'done' : 'confirm',
            'action' => $request->fullUrl(),
        ]);
    }

    public function confirm(Request $request, CacheContext $cache, string $lead): Response
    {
        $cache->doNotCache();

        if (! $request->hasValidSignature()) {
            return response()->view('unsubscribe', ['state' => 'invalid', 'action' => null], 403);
        }

        $found = ResourceLead::query()->find($lead);

        if ($found !== null) {
            EmailSuppression::suppress($found->email, 'unsubscribed');

            $found->forceFill([
                'marketing_consent' => false,
                'unsubscribed_at' => $found->unsubscribed_at ?? now(),
            ])->save();
        }

        return response()->view('unsubscribe', ['state' => 'done', 'action' => null]);
    }
}
