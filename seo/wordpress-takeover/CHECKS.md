# CHECKS: inherited WordPress site checklist

Stage 4, 8 Dec 2026, on http://portfolio.test/article/taking-over-a-wordpress-site (installed locally with
`site:install-content --only=articles --slug=taking-over-a-wordpress-site --publish`).

## rawcheck (as Googlebot, no JavaScript), keyword "inherited a wordpress site"

All PASS: 200, indexable, content in the raw HTML (1 H1, about 2,470 words), one H1, title 51 characters with
the keyword first, keyword in the H1, self canonical, no hreflang needed, JSON-LD parses (Organization,
Person, WebSite, WebPage, BreadcrumbList, ImageObject, Article).

- LOOK answer passage: the first paragraph after the H1, two sentences, a step and a number (12, 7).
- LOOK sitemap: the local index points at https://chrisgarlick.com children (404 until it's live);
  `public/sitemap-article.xml` lists the page after `cms:seo-files`.
- Links in: rawcheck only greps Markdown, and all three are kit JSON links, found with grep:
  services/wordpress.json "Inherited site checklist", pages/how-i-work.json "My first-hour checklist",
  tools/site-audit.json "WordPress takeover checklist". Each anchor is used once, for this page only.
  Rendered on all three local pages.

## Kritano (built at edeadde, `scan http://portfolio.test --max-pages 80 --mobile --keyword ...`)

Scores for the page: accessibility 100, SEO 100, security 100, performance 90, structured data 92, content 72.

Compared with two published articles (zapier-vs-custom-ai, ai-consultant-vs-agency-uk), the page has one
finding they don't:

- `aeo-no-faq-section`: "No FAQ schema or question-based headings found". The page has 11 question H2s, but
  the article template puts a number span in each h2 (`<span class="kit-prose-number">01</span> Who else can
  log in?`) and Kritano's questionHeading pattern needs the text to start with What/How/Who. The other two
  articles pass only because of their FAQ h3s. A Kritano or template matter, not this page's (lesson logged).

Fixed during the check: `aeo-no-definition-blocks` (a definition of a nulled plugin added, which the page
needed anyway) and `missing-srcset` (720w copies of the body images, and ArticleProse now gives
`/images/...` figures their width, height and srcset). Every other finding (render-blocking CSS, fonts,
author sameAs, long sentences, keyword density) is on all 42 pages: template or site-wide.

Not measured on a local origin: security headers, compression, caching. Run again on the live URL after the
deploy.

## Images

| File | Size | Notes |
|---|---|---|
| media/inherited-wordpress-site-desk.jpg (hero, featured_image) | 2400x1260, 139 KB | cg-cms makes WebP at 800/1200/1600w with srcset; width and height set; loads eagerly with fetchpriority high (template change), as it's the first image |
| /og/article/taking-over-a-wordpress-site.jpg | 1200x630, 61 KB | og:image via the entry's seo og_image |
| first-hour-checklist.webp (+720w) | 1440x2136, 114 KB (47 KB) | lazy, width/height/srcset from ArticleProse |
| wordpress-plugins-screen.webp (+720w) | 1440x863, 109 KB (40 KB) | lazy, width/height/srcset |

AVIF: cg-cms emits AVIF only where its GD can encode it (not on this Mac); the body figures are WebP with
no fallback, which every current browser reads.

## Hub check

`check` (chris-garlick) on the page's words: no hard-rule violations apart from the Typeset proposal rule,
which fires on any page copy (Hub lesson les_01M90R5NJH1G).

## Tests

`ArticlePagesTest`: the new image-size test passes; "installs every article ... each with an answer passage"
updated (the takeover article now has its answer). Full suite: Chris (ship.sh runs it).
