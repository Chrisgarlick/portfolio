# Checks (stage 4, and what stage 5 and 7 re-run)

The technical check reports; it never changes the page's words. Every failure is written into
`seo/<slug>/CHECKS.md` with the line of HTML that proves it (Kritano's `snippet`, or rawcheck's line).

## 1. Get the page somewhere to check

There's no public preview of a draft cg-cms entry, so check the page locally, then again live after Chris deploys.

```sh
cd ~/dev/chris/portfolio
bin/dev-db                                     # Docker Postgres on 55432 (Docker Desktop running)
php artisan site:install-content --only=services --slug=<slug> --publish   # local database only
#   articles: --only=articles; a page: --only=pages (plus its config/site.php entry)
curl -sI http://portfolio.test/<path> | head -1 # Herd serves it; never start a server
```

Never run `site:install-content` against the live server, and never deploy: Chris does both.

## 2. Kritano (the main check)

The CLI runs Kritano's real rules and scoring on the Mac, with no account (Hub lesson les_01M8EPS66HRP).
Build it first, so the newest rules are in (the binary in `bin/` can be weeks old):

```sh
make -C ~/dev/chris/kritano/app build
K=~/dev/chris/kritano/app/bin/kritano
$K scan http://portfolio.test --max-pages 80 --mobile --ignore-robots \
   --keyword "<keyword>" --report "$TMPDIR/kritano-<slug>.json"
```

Start the crawl at the homepage, not the page, so the site-level rules (links in, orphan, duplicates) see
every page that links to it. Then pull out this page's findings and the site-level ones:

```sh
jq -r --arg u "http://portfolio.test/<path>" '.pages[] | select(.url==$u) | .findings[]
  | "\(.severity) \(.ruleId): \(.message)\n    \(.snippet // "")"' "$TMPDIR/kritano-<slug>.json"
jq -r '.siteFindings[]? | "\(.ruleId): \(.message)"' "$TMPDIR/kritano-<slug>.json"
```

Copy what matters into CHECKS.md; the report itself stays in `$TMPDIR` (it's large and re-made each run).
After the deploy, run the same scan on `https://chrisgarlick.com` (or Kritano's hosted app) for the live
answers: security headers, compression and caching are "not measured" on a local origin.

### The rules that make up the technical stage

| Post 8's check | Kritano rule ids |
|---|---|
| One H1, the keyword in it | `missing-h1`, `multiple-h1`, `keyword-not-in-h1`, `heading-hierarchy` |
| Title under 60 characters, the keyword in it | `missing-title`, `title-too-short`, `title-too-long`, `keyword-not-in-title`, `duplicate-title` |
| Meta description | `missing-meta-description`, `meta-description-too-short`, `meta-description-too-long`, `keyword-not-in-meta`, `duplicate-meta-description` |
| Self canonical | `missing-canonical`, `self-referencing-canonical` |
| Hreflang | `missing-hreflang`, `invalid-hreflang`, `hreflang-missing-self` |
| Valid structured data | `no-structured-data`, `invalid-json-ld-syntax`, `missing-schema-type`, `missing-required-fields`, `missing-recommended-fields`, `article-missing-author` |
| Indexable | `noindex-page`, `redirect-chain` |
| Links | `no-internal-links`, `orphan-page`, `broken-link`, `broken-anchor-links` |
| Enough content, answer first | `thin-content`, `keyword-not-in-intro`, `aeo-no-summary-statement` |
| Layout shift on a phone (`--mobile`) | `cls-poor`, `cls-needs-improvement`, `perf-mobile-overflow`, `perf-mobile-viewport` |

Being added to Kritano now (x-posts-summary 3.1 and build step 4); use whatever ids the scan reports and
put them in this table once they land:
- **content present without JavaScript** (H1 and sections in the raw HTML)
- **internal links in: 5+** (site level, from crawled same-site pages)
- **page not in the sitemap**
- **the same link text for different pages** (duplicate anchors)
- **hreflang that doesn't point both ways**
- **evidence**: the HTML line that proves each finding

Until a rule exists, the fallback below covers it.

## 3. Raw HTML, without JavaScript (the fallback, and the quick check after a deploy)

```sh
skills/seo-page/bin/rawcheck http://portfolio.test/<path> --keyword "<keyword>" --links-in
curl -s -A "Mozilla/5.0 (compatible; Googlebot/2.1)" http://portfolio.test/<path> | grep -n -E "<h1|<title|canonical|hreflang|ld\+json"
```

rawcheck fetches as Googlebot, and prints PASS, FAIL or LOOK for: status, indexable, content in the raw HTML,
one H1, title length and keyword first, self canonical, hreflang, JSON-LD parses, the answer passage (first
real paragraph after the H1), internal links out, in the sitemap (it follows a sitemap index), and with
`--links-in` the links to the page from `database/content` and their anchors. It only greps Markdown links:
a link in a page's JSON blocks (`"url": "/services/..."`) needs `grep -rn '"/<path>"' database/content` too.

## 4. Links in (before the page goes live)

- 3 to 5 pages on the same topic link to it, inside their text, never only from a menu or footer.
- Each anchor is the keyword or a close variant, and no anchor points at two different pages:
  `grep -rn "\[<anchor>\]" database/content` shows one target.
- The new page links back to them where it reads naturally.

## 5. Before calling a stage done

- `check` (Hub, client chris-garlick) on the page's words: fix every hard-rule violation, weigh the advice.
  For page copy pass no `for` (a Typeset-only proposal rule can fire on the word "scope": ignore that one,
  Hub lesson les_01M90R5NJH1G).
- The page compared with its parent template block by block, if it was copied (Hub rule rul_01M983MBE4AB).
- The tests: `php artisan test --compact --filter=<the page's test>`, and ask Chris to run the full suite
  (ship.sh runs it anyway).
