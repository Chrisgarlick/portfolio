<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The words beside the guide form's optional box, and their version.
 *
 * The version is stored with every yes (resource_leads.consent_wording_version),
 * so a consent can always be matched to the exact words agreed to. Change the
 * wording, change the version: keep the old one in HISTORY so old consents
 * can still be read.
 *
 * The emails it allows: tips on websites and AI, at most weekly (sometimes
 * every two weeks), from newsletter@chrisgarlick.com through Graph (the
 * content app's newsletter, Phase N).
 *
 * PECR: a free download isn't a sale, so the soft opt-in doesn't cover later
 * emails. The box is separate, unticked and optional, and the guide is sent
 * either way.
 */
final class GuideConsent
{
    public const VERSION = '2026-12-08';

    public const BOX = 'Send me tips on websites and AI from Chris, no more than once a week. Unsubscribe any time.';

    /** @var array<string, string> version => the words */
    public const HISTORY = [
        '2026-12-08' => self::BOX,
    ];
}
