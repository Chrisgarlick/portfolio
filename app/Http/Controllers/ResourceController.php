<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Content\KitPage;
use Cg\Cms\Cache\CacheContext;
use Cg\Cms\Cache\CollectionVersion;
use Cg\Cms\Models\Entry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * /resources: the free guides, and each guide's page.
 *
 * A guide is a resource with an answer passage (database/content/resources,
 * installed with deploy/install-content.sh --resources): it is listed on
 * /resources and gets the Nightfolio page. The older AI resources have none;
 * their pages redirect to the articles that carry their downloads now
 * (site:consolidate), so they are never listed.
 *
 * The gate behind each page (lead capture, signed download links, Typeset
 * rendering) is ResourceGateController.
 */
final class ResourceController extends Controller
{
    public function __construct(
        private readonly CacheContext $cacheContext,
        private readonly CollectionVersion $versions,
    ) {}

    public function index(): View
    {
        $this->cacheContext->registerCollection('resource');

        $guides = Cache::remember(
            $this->versions->key('resource', 'guides-v1'),
            now()->addHours(6),
            fn (): array => Entry::query()
                ->collection('resource')
                ->published()
                ->orderBy('sort_order')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->filter(fn (Entry $resource): bool => self::isGuide($resource))
                ->map(fn (Entry $resource): array => [
                    'title' => $resource->title,
                    'display_title' => (string) ($resource->value('display_title') ?: $resource->title),
                    'url' => $resource->url(),
                    'summary' => (string) $resource->value('summary', ''),
                    'preview' => (string) $resource->value('preview_image', ''),
                    'preview_alt' => (string) $resource->value('preview_alt', ''),
                ])
                ->values()
                ->all(),
        );

        $chrome = KitPage::chrome();

        if ($chrome !== null) {
            $this->cacheContext->registerEntry($chrome['entry']);
        }

        return view('resources.kit-index', ['guides' => $guides, 'chrome' => $chrome]);
    }

    public function show(string $slug): View
    {
        $resource = Entry::query()
            ->collection('resource')
            ->published()
            ->where('slug', $slug)
            ->first() ?? throw new NotFoundHttpException;

        $this->cacheContext->registerEntry($resource);

        // A guide with an answer passage gets the Nightfolio page, between
        // the kit home page's masthead and footer, as articles do. The old
        // resources keep their template.
        $chrome = KitPage::chrome();

        if (self::isGuide($resource)) {
            if ($chrome !== null) {
                $this->cacheContext->registerEntry($chrome['entry']);
            }

            return view('resources.kit-show', ['resource' => $resource, 'chrome' => $chrome]);
        }

        $sector = (string) $resource->value('sector', 'All');

        return view('resources.show', [
            'resource' => $resource,
            'sectorLabel' => $sector !== '' && $sector !== 'All' ? $sector : null,
        ]);
    }

    /** A free guide: a resource with an answer passage under its title. */
    private static function isGuide(Entry $resource): bool
    {
        return trim((string) $resource->value('answer', '')) !== '';
    }
}
