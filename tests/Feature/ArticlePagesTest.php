<?php

declare(strict_types=1);

use App\Content\ArticleProse;
use Cg\Cms\Models\Entry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
| The writing in the Nightfolio style: every article renders in the day
| layout between the kit home page's masthead and footer, its stored body in
| kit's prose, with the next article as a green band; /article is a kit page
| (database/content/pages/article.json) around the list of every published
| article. The two newest articles are drafts until Chris approves them; the
| WordPress takeover article was approved for 9 Dec 2026 (46bfefc).
*/

beforeEach(function (): void {
    $this->artisan('site:install-content', ['--only' => ['services', 'pages'], '--publish' => true])->assertSuccessful();
    // These tests number and order the articles against the law firm one as the
    // only published file article, so the AI articles brought over from the
    // live site (8 Dec 2026) are left out here and tested on their own below.
    // The WordPress takeover article (published since 46bfefc) is set back to
    // draft here and has its own test below, which installs it again.
    $this->artisan('site:install-content', ['--only' => ['articles'], '--publish' => true, '--slug' => [
        'ai-client-intake-law-firms',
        'caching-pages-to-disk-laravel',
        'chrisgarlick-com-lcp-3-seconds-to-under-2',
        'taking-over-a-wordpress-site',
    ]])->assertSuccessful();
    Entry::query()->collection('article')->where('slug', 'taking-over-a-wordpress-site')->update(['status' => 'draft']);
});

it('renders an article as a kit page with its body, Article JSON-LD and canonical', function (): void {
    $article = Entry::query()->collection('article')->where('slug', 'ai-client-intake-law-firms')->firstOrFail();
    $domain = rtrim((string) config('cg-cms.site.domain'), '/');

    $this->get('/article/ai-client-intake-law-firms')
        ->assertOk()
        ->assertSee('data-mode="day"', false)
        ->assertSee('<header class="kit-section-header"', false)
        ->assertSee('kit-section-footer', false)
        ->assertSee('href="/article" aria-current="true"', false)
        ->assertSee('<h1 class="kit-hero-title">AI client intake for law firms:<br>', false)
        ->assertSee('<em>from enquiry to matter open</em></h1>', false)
        ->assertSee('Writing 01 · AI')
        ->assertSee('min read')
        ->assertSee('<div class="kit-prose">', false)
        ->assertSee('<h2 id="what-intake-looks-like-today" class="kit-prose-heading"><span class="kit-prose-number">01</span> What intake looks like today</h2>', false)
        // A long read lists its sections first, linking to each heading.
        ->assertSee('<nav class="kit-article-toc" aria-labelledby="article-contents">', false)
        ->assertSee('<a href="#what-intake-looks-like-today"><span class="kit-article-toc-number" aria-hidden="true">01</span>What intake looks like today</a>', false)
        // The author, with credentials and a way to find out more.
        ->assertSee('I founded <a href="/work/kritano-website-audits">Kritano</a>', false)
        ->assertSee('<a href="/about">More about me</a>', false)
        ->assertSee('<ul class="kit-prose-list">', false)
        ->assertSee('Client intake is one of the most repetitive jobs in a law firm.')
        ->assertSee('"@type":"Article"', false)
        ->assertSee('<link rel="canonical" href="'.$domain.'/article/ai-client-intake-law-firms"', false)
        ->assertSee('<title>'.e($article->seo['title'] ?? ''), false)
        // The old template's pieces are gone.
        ->assertDontSee('Need help with this?');
});

it('renders a legacy rich text article and links the next one along', function (): void {
    makeArticle('older-article', 'An older article: from the archive', [
        'published_at' => now()->subYear(),
        'data' => ['excerpt' => 'Older.', 'services' => ['laravel'], 'body' => [
            'type' => 'doc',
            'content' => [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'A heading']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Legacy body copy.']]],
                ['type' => 'codeBlock', 'content' => [['type' => 'text', 'text' => 'php artisan up']]],
            ],
        ]],
    ]);

    // The newest article's next is the older one; the oldest wraps to the newest.
    $this->get('/article/ai-client-intake-law-firms')
        ->assertOk()
        ->assertSee('kit-article-next', false)
        ->assertSee('Next article →  02 · Laravel')
        ->assertSee('<a href="/article/older-article">', false)
        ->assertSee('AN OLDER ARTICLE: <em>from the archive</em>', false);

    $this->get('/article/older-article')
        ->assertOk()
        ->assertSee('Writing 02 · Laravel')
        ->assertSee('Legacy body copy.')
        ->assertSee('<span class="kit-prose-number">01</span> A heading', false)
        // One section: no table of contents.
        ->assertDontSee('kit-article-toc', false)
        ->assertSee('<figure class="kit-prose-code"><pre tabindex="0">', false)
        ->assertSee('<a href="/article/ai-client-intake-law-firms">', false);
});

it('keeps the old article template without a kit home page', function (): void {
    Entry::query()->collection('page')->where('slug', 'home')->delete();

    $this->get('/article/ai-client-intake-law-firms')
        ->assertOk()
        ->assertDontSee('data-mode="day"', false)
        ->assertSee('Need help with this?');
});

it('leaves the two draft articles as drafts, even with --publish', function (string $slug): void {
    $entry = Entry::query()->collection('article')->where('slug', $slug)->firstOrFail();

    expect($entry->status)->toBe('draft')
        ->and(json_encode($entry->value('body')))->toContain('Chris to');

    $this->get("/article/{$slug}")->assertNotFound();
})->with([
    'caching-pages-to-disk-laravel',
    'chrisgarlick-com-lcp-3-seconds-to-under-2',
]);

it('publishes the WordPress takeover article, approved for 9 Dec 2026', function (): void {
    $this->artisan('site:install-content', ['--only' => ['articles'], '--publish' => true])->assertSuccessful();
    $entry = Entry::query()->collection('article')->where('slug', 'taking-over-a-wordpress-site')->firstOrFail();

    expect($entry->status)->toBe('published')
        ->and(json_encode($entry->value('body')))->not->toContain('Chris to');

    $this->get('/article/taking-over-a-wordpress-site')->assertOk();
});

it('serves /article as a kit page: opener, the newest featured, every article listed, filters, CTA', function (): void {
    makeArticle('older-article', 'An older article', [
        'published_at' => now()->subYear(),
        'data' => ['excerpt' => 'Older excerpt.', 'services' => ['laravel'], 'body' => tiptapParagraph('Old.')],
    ]);
    makeArticle('draft-article', 'A draft article', ['status' => 'draft']);
    $domain = rtrim((string) config('cg-cms.site.domain'), '/');

    $this->get('/article')
        ->assertOk()
        ->assertSee('data-mode="night"', false)
        ->assertSee('<header class="kit-section-header"', false)
        ->assertSee('<em>real projects.</em>', false)
        // The newest, featured.
        ->assertSee('01 · AI · new')
        ->assertSee('AI CLIENT INTAKE FOR LAW FIRMS:', false)
        ->assertSee('href="/article/ai-client-intake-law-firms"', false)
        // The rest, as cards carrying their topics for the filter.
        ->assertSee('data-topic-card="laravel"', false)
        ->assertSee('href="/article/older-article"', false)
        ->assertSee('02 · Laravel')
        ->assertSee('Older excerpt.')
        ->assertDontSee('A draft article')
        ->assertDontSee('Caching pages to disk')
        // Filters only for topics with articles.
        ->assertSee('data-topic-filter', false)
        ->assertSee('data-topic="laravel" aria-pressed="false">Laravel</button>', false)
        ->assertSee('data-topic="ai" aria-pressed="false">AI</button>', false)
        ->assertDontSee('data-topic="wordpress"', false)
        ->assertSee('Check my site')
        ->assertSee('kit-section-footer', false)
        ->assertSee('<link rel="canonical" href="'.$domain.'/article"', false)
        ->assertSee('"@type":"CollectionPage"', false)
        // The writing as a Blog listing its published posts, not the draft.
        ->assertSee('"@type":"Blog"', false)
        ->assertSee('"@type":"BlogPosting","headline":"An older article","url":"'.$domain.'/article/older-article"', false)
        ->assertDontSee('"headline":"A draft article"', false);
});

it('keeps the old listing at /article without a published article page', function (): void {
    Entry::query()->collection('page')->where('slug', 'article')->delete();

    $this->get('/article')
        ->assertOk()
        ->assertDontSee('data-mode="night"', false)
        ->assertSee('building for the web');
});

it('sets article titles the way the design does', function (): void {
    expect(ArticleProse::displayTitle('Caching pages to disk: how it works'))->toBe("Caching pages to disk:\n*how it works*")
        ->and(ArticleProse::displayTitle('Caching: fast', true, false))->toBe('CACHING: *fast*')
        ->and(ArticleProse::displayTitle('No colon here', true))->toBe('NO COLON HERE');
});

it('styles a table cg-cms has already wrapped as kit prose', function (): void {
    $html = ArticleProse::html('<div class="prose-table-wrap"><table><tr><th>A</th></tr><tr><td>1</td></tr></table></div>');

    expect($html)->toContain('class="prose-table-wrap kit-prose-table"')
        ->and($html)->toContain('tabindex="0"');
});

it('gives an article image from public/ its width and height, and lazy-loads it', function (): void {
    $html = ArticleProse::html('<p><img src="/images/articles/taking-over-a-wordpress-site/first-hour-checklist.webp" alt="The checklist"></p><p><img src="https://example.com/x.png" alt="Elsewhere"></p>');

    expect($html)->toContain('width="1440" height="2136"')
        ->and($html)->toContain('srcset="/images/articles/taking-over-a-wordpress-site/first-hour-checklist-720w.webp 720w, /images/articles/taking-over-a-wordpress-site/first-hour-checklist.webp 1440w"')
        ->and($html)->toContain('loading="lazy"')
        ->and(substr_count($html, 'width="'))->toBe(1);
});

it('puts the answer passage under the title, in place of the excerpt, in the raw HTML', function (): void {
    $this->artisan('site:install-content', ['--only' => ['articles'], '--publish' => true, '--slug' => ['zapier-vs-custom-ai']])->assertSuccessful();
    $article = Entry::query()->collection('article')->where('slug', 'zapier-vs-custom-ai')->firstOrFail();
    $answer = (string) $article->value('answer');

    expect($answer)->toStartWith('Keep Zapier if you run fewer than about 5,000 tasks a month');

    $html = $this->get('/article/zapier-vs-custom-ai')->assertOk()->getContent();
    $h1 = strpos($html, '</h1>');
    $firstParagraph = strpos($html, '<p', $h1);

    // The answer is the first paragraph after the h1; the excerpt isn't shown
    // on the page, though it stays the meta description.
    expect(substr($html, $firstParagraph, 200))->toContain('kit-article-answer')
        ->and($html)->toContain(e($answer))
        ->and(substr_count($html, '<p class="kit-hero-lede"'))->toBe(0);
});

it('installs every article brought over from the live site, each with an answer passage', function (): void {
    $this->artisan('site:install-content', ['--only' => ['articles'], '--publish' => true])->assertSuccessful();

    $published = Entry::query()->collection('article')->where('status', 'published')->get();

    expect($published)->toHaveCount(22) // the 21 live articles and the WordPress takeover article
        ->and($published->filter(fn (Entry $entry): bool => trim((string) $entry->value('answer')) === '')->pluck('slug')->all())
        ->toBe([]);
});
