<?php

declare(strict_types=1);

namespace App\Providers;

use App\Content\Accent;
use App\Mail\Transport\GraphTransport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * A Columns block's tint picks one of the site's colours, so a column
     * wears the same red, blue or violet as the service it links to.
     */
    public function register(): void
    {
        config(['cg-cms.block_tints' => Accent::COLOURS]);

        // Static pages outside any collection, so the sitemap lists them.
        config(['cg-cms.seo.sitemap_paths' => ['/privacy', '/terms']]);
    }

    /**
     * App\Listeners\LogOutboundEmail is not registered here on purpose. Laravel
     * discovers listeners in app/Listeners by their handle() type, and an
     * explicit Event::listen as well logs every email twice.
     */
    public function boot(): void
    {
        $this->rateLimits();

        // MAIL_MAILER=graph: the site's mail from hello@ through Microsoft Graph.
        Mail::extend('graph', fn (array $config): GraphTransport => new GraphTransport(
            tenantId: (string) ($config['tenant_id'] ?? ''),
            clientId: (string) ($config['client_id'] ?? ''),
            clientSecret: (string) ($config['client_secret'] ?? ''),
            sender: (string) ($config['sender'] ?? ''),
            saveToSentItems: (bool) ($config['save_to_sent_items'] ?? true),
        ));
    }

    /**
     * Per-IP limits for the public endpoints, ported from the live site's
     * in-memory maps. Those reset on every restart and were per-process; these
     * live in the cache store, so they hold across workers and deploys.
     *
     * A 429 is answered as JSON with the live wording, because the pages that
     * call these show the message as it arrives.
     */
    private function rateLimits(): void
    {
        $perHour = fn (string $name, int $max) => RateLimiter::for(
            $name,
            fn (Request $request): Limit => Limit::perHour($max)
                ->by($name.'|'.$request->ip())
                ->response(fn () => response()->json(['error' => 'Too many requests. Please try again later.'], 429)),
        );

        $perHour('site-audit', 10);
        $perHour('audit-intake', 5);
        $perHour('resource-request', 5);
        $perHour('unsubscribe', 20);
        $perHour('diagnostic', 10);
        $perHour('data-delete', 10);
    }
}
