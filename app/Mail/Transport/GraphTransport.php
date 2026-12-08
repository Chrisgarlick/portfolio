<?php

declare(strict_types=1);

namespace App\Mail\Transport;

use App\Mail\TrackedMail;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends the site's mail from one Microsoft 365 mailbox through Graph.
 *
 * Hub decision dec_01M9B3XZC8T6 (8 Dec 2026): chrisgarlick.com's emails go
 * from hello@chrisgarlick.com through Microsoft Graph, not Resend.
 *
 * The site sends with nobody signed in, so this is the client credentials
 * flow: the site's own Entra app, whose Mail.Send is granted in Exchange
 * (RBAC for Applications) for the hello@ mailbox only. The token is cached
 * until five minutes before it expires.
 *
 * Every message goes out as the configured mailbox (POST
 * /users/{sender}/sendMail) and is saved to its Sent Items, unless it says
 * otherwise (TrackedMail::SENT_COPY_HEADER). Graph accepts
 * only custom headers that start with "x-", so the X-CG-* tracking headers
 * pass through and anything else (List-Unsubscribe among them) can't be set:
 * unsubscribe links go in the body.
 */
final class GraphTransport extends AbstractTransport
{
    public const GRAPH = 'https://graph.microsoft.com/v1.0';

    public function __construct(
        private readonly string $tenantId,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $sender,
        private readonly bool $saveToSentItems = true,
    ) {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'graph://'.$this->sender;
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->tenantId === '' || $this->clientId === '' || $this->clientSecret === '' || $this->sender === '') {
            throw new TransportException('Graph mail is not configured: set MS_GRAPH_TENANT_ID, MS_GRAPH_CLIENT_ID, MS_GRAPH_CLIENT_SECRET and MAIL_FROM_ADDRESS.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $this->post($this->payload($email), retried: false);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function post(array $payload, bool $retried): void
    {
        try {
            $response = Http::withToken($this->token())
                ->acceptJson()
                ->timeout(20)
                ->post(self::GRAPH.'/users/'.rawurlencode($this->sender).'/sendMail', $payload);
        } catch (ConnectionException $e) {
            throw new TransportException('Could not reach Microsoft Graph: '.$e->getMessage(), 0, $e);
        }

        // A token revoked or rotated early: fetch a fresh one, once.
        if ($response->status() === 401 && ! $retried) {
            Cache::forget($this->cacheKey());
            $this->post($payload, retried: true);

            return;
        }

        if (! $response->successful()) {
            $error = (string) ($response->json('error.code') ?? $response->status());
            $detail = mb_substr((string) ($response->json('error.message') ?? $response->body()), 0, 300);

            throw new TransportException("Graph sendMail failed ({$error}): {$detail}");
        }
    }

    private function token(): string
    {
        $cached = Cache::get($this->cacheKey());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = Http::asForm()->timeout(20)->post("https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token", [
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'scope' => 'https://graph.microsoft.com/.default',
            ]);
        } catch (ConnectionException $e) {
            throw new TransportException('Could not reach Microsoft sign-in: '.$e->getMessage(), 0, $e);
        }

        $token = (string) $response->json('access_token', '');

        if (! $response->successful() || $token === '') {
            $error = (string) ($response->json('error') ?? $response->status());

            throw new TransportException("Microsoft sign-in refused the site's app ({$error}). Check the client id, secret and tenant.");
        }

        $ttl = max(60, (int) $response->json('expires_in', 3600) - 300);
        Cache::put($this->cacheKey(), $token, $ttl);

        return $token;
    }

    private function cacheKey(): string
    {
        return 'mail:graph:token:'.sha1($this->tenantId.'|'.$this->clientId);
    }

    /**
     * The Graph message for an email.
     *
     * @return array<string, mixed>
     */
    private function payload(Email $email): array
    {
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();

        $message = array_filter([
            'subject' => (string) $email->getSubject(),
            'body' => $html !== null
                ? ['contentType' => 'HTML', 'content' => is_string($html) ? $html : stream_get_contents($html)]
                : ['contentType' => 'Text', 'content' => is_string($text) ? $text : (string) ($text === null ? '' : stream_get_contents($text))],
            'toRecipients' => $this->recipients($email->getTo()),
            'ccRecipients' => $this->recipients($email->getCc()),
            'bccRecipients' => $this->recipients($email->getBcc()),
            'replyTo' => $this->recipients($email->getReplyTo()),
            'internetMessageHeaders' => $this->customHeaders($email),
            'attachments' => $this->attachments($email),
        ], fn (mixed $value): bool => $value !== []);

        $copy = $email->getHeaders()->get(TrackedMail::SENT_COPY_HEADER)?->getBodyAsString();

        return ['message' => $message, 'saveToSentItems' => $this->saveToSentItems && $copy !== 'no'];
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, array{emailAddress: array{address: string, name?: string}}>
     */
    private function recipients(array $addresses): array
    {
        return array_map(fn (Address $address): array => [
            'emailAddress' => array_filter([
                'address' => $address->getAddress(),
                'name' => $address->getName(),
            ], fn (string $value): bool => $value !== ''),
        ], $addresses);
    }

    /**
     * Graph takes only headers whose names start with "x-".
     *
     * @return array<int, array{name: string, value: string}>
     */
    private function customHeaders(Email $email): array
    {
        $headers = [];

        foreach ($email->getHeaders()->all() as $header) {
            if (str_starts_with(strtolower($header->getName()), 'x-')) {
                $headers[] = ['name' => $header->getName(), 'value' => $header->getBodyAsString()];
            }
        }

        return $headers;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function attachments(Email $email): array
    {
        $files = [];

        foreach ($email->getAttachments() as $part) {
            $files[] = [
                '@odata.type' => '#microsoft.graph.fileAttachment',
                'name' => $part->getFilename() ?? 'attachment',
                'contentType' => $part->getMediaType().'/'.$part->getMediaSubtype(),
                'contentBytes' => base64_encode($part->getBody()),
            ];
        }

        return $files;
    }
}
