<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ResourceLead;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The guide someone asked for: a signed link to the PDF (good for a week),
 * one question, and an unsubscribe link. Sent to everyone who asks, ticked
 * box or not, because it's what they asked for; it carries no offer, so it
 * stays a service email (the sign-up card on the redesign board).
 *
 * Replies go to hello@, where Chris answers them himself. The unsubscribe
 * link is in the body: the site sends through Microsoft Graph, which can't
 * set List-Unsubscribe headers.
 */
final class ResourceDelivery extends TrackedMail
{
    public function __construct(
        public readonly ResourceLead $lead,
        public readonly string $resourceTitle,
        public readonly string $url,
        public readonly ?string $formatsUrl,
        public readonly string $unsubscribeUrl,
    ) {}

    public function envelope(): Envelope
    {
        $from = (string) config('mail.from.address');

        return new Envelope(
            subject: "Your guide: {$this->resourceTitle}",
            replyTo: $from !== '' ? [new Address($from, (string) config('mail.from.name'))] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.resource-delivery', text: 'mail.resource-delivery-text');
    }

    protected function template(): string
    {
        return 'resource_delivery';
    }

    /** No copy in hello@'s Sent Items: a lead without consent is deleted after 90 days. */
    protected function keepSentCopy(): bool
    {
        return false;
    }
}
