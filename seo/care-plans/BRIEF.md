# BRIEF: website care plan (North East)

Stage 1, strategist. Written 7 Dec 2026 for Hub run run_01M98HVWC1BDXDGR82F1J5REBW, the first run of the
seo-page skill. The page is the care plans service page in the four-pillar rebuild (rebuild run
run_01M98GZ5B6881Y7P55NDC2J2RJ, Board card "Page: Care plans" 01M9071QCWGE on board 01M72MZABYQ08S9TNJ5R91KYTS).
Nothing here is invented: every figure names its source and date; anything missing says "not known".

## The search

- **Keyword:** website care plan (head term), with the region in the title: "website care plans, North East"
- **Close variants (read in SERP.md):** website care plans north east; website maintenance newcastle;
  website care plan for a site someone else built (the takeover angle)
- **Page:** /services/care-plans (new; the rebuild's third pillar, 25% of posts)
- **Pattern:** none yet. It can become the parent of "website care plan for <industry>" variants (x-posts-summary 2.1).

## Data, with sources

| What | Figure | Source and date |
|---|---|---|
| Search volume | not known (no paid keyword tool) | - |
| Difficulty | judged from the top 10 below | serp, 7 Dec 2026 |
| Our impressions for care, maintenance, support or North East queries | none (0 of 227 queries) | Search Console export, last 12 months to 6 Oct 2026 (`chrisgarlick.com-Performance-on-Search-2026-10-06/Queries.csv`) |
| Our nearest pages | /services/wordpress ("After launch" section, "06 Care" card); /article/taking-over-a-wordpress-site | the site's content, 7 Dec 2026 |
| Exact phrase in top-10 titles | "website care plan": 7 of 9; "care plan" for the North East search: 4 of 9; "website maintenance newcastle": 1 of 9; the takeover phrase: 0 of 9 | serp, 7 Dec 2026 (Serper returned 9 organic results each) |
| Who ranks | small studios and freelancers, several outside the UK (AU, IE) for the head term; nine Newcastle studios for "website maintenance newcastle"; for "website care plans north east" a mixed page: two care plan pages, a guide, a Sunderland web design page, a council login, an IT directory, the Chamber of Commerce | serp, 7 Dec 2026 |

**Winnability:**
- *website care plan* (head): **medium to low**. The phrase is in 7 of 9 titles, but those sites are small
  studios, not big brands, and several aren't UK.
- *website care plans north east*: **high**. Only 4 of 9 results are about care plans at all; the rest
  (a council login, an IT directory, the Chamber) show Google has little to offer. Whether anyone searches it
  is not known: a results page this weak can mean few searches.
- *website maintenance newcastle*: **medium**. Nine local service pages, but the exact phrase is in only one
  title; most say "Website Support & Maintenance Newcastle" or similar.
- The takeover phrase: no title has it, and the results are generic care plan guides. Nobody searches that
  wording, so it's an angle for a section and the article link, not the keyword.

**The call:** target "website care plan" on the page, with "North East" in the title and the first screen,
so it can win the weak regional searches first and build towards the head term. That needs the location
confirmed (Questions, 1).

## What the searcher wants

A small business owner with a live website wants someone to keep it updated, backed up, secure and working
every month, and wants to know what that covers and whether it's worth it before asking.

**Page type that wins today:** a service page that explains what's included, then tiers or plans, then an FAQ
(the North East and Newcastle results are all service pages; the head term mixes service pages and "what is a
care plan" guides).

## What Chris can honestly offer

From `_studio` business/care-plans.md v14 (decided 24 Nov 2026) and the rebuild's page card:
- Three tiers (working names Essentials, Growth, Partner), by who each is for, with **no prices** on the site
  (Hub decision of 10 Nov 2026; Hub rule rul_01M72NYKYJJ5 covers social).
- Hosting on his servers with production and a UAT copy where changes are tested and signed off first;
  Sentry (uptime, health, security) and Kritano checks in every plan; daily backups kept 30 days and monthly
  backups kept by tier, off-site in AWS S3 London.
- Sites he didn't build: a one-off takeover check first, then the plan.
- Shopify stores: plans of their own (Shopify hosts the store).
- Care without hosting, for a site that stays on its own server.

**Go / stop:** **Go, with conditions.** Care plans are a decided offer, so the page can be written. It may claim
only what's running at launch: Chris confirms the client server, the UAT server and the S3 backups exist (the
page card asks the same). "What a care plan is" is still TBC in Chris's words, and the *(s)* figures (patch
times, hours, reply times) stay off the page until he settles them.

## Proof

| Proof Chris has | Where it is |
|---|---|
| A real Kritano scan of chrisgarlick.com (scores, findings) | `~/dev/chris/kritano/marketing/scans/2026-11-27/cg-scan.json`; the live scan clip in the 8 Dec care plan carousel (content post #3) |
| A real WordPress update and the security status, recorded | the 8 Dec care plan carousel's recordings (content post #3) |
| Sentry watching his own sites: the bad user agents table | `board/ai.md` step 2 (IPs hidden) |
| How he takes over a site someone else built | /article/taking-over-a-wordpress-site (published, portfolio 46bfefc) |
| Kritano itself: his product, 270 checks per the case study | /work/kritano-website-audits |

**Missing (needs from Chris, never invented):**
- Where he's based or which area he serves: neither Hub nor the site says "North East" or "Newcastle" today.
  Scout's campaigns target North East companies, which suggests it, but the page can't say it until he does.
- A care client to name, or an anonymised one with permission (none on record).
- Uptime or response figures from Sentry for any client site (none on record).
- Confirmation that the client server, UAT server and S3 backups are running.
- His own sentence for "what a care plan is" (care-plans.md: TBC), and the tier names.

## Links in (3 to 5, added before the page goes live)

Inside the text, never a menu or footer; no anchor used for another page (`grep -rn -i "care plan" database/content`
on 7 Dec 2026: only the /services card label and the WordPress "06 Care" card title, neither a link).

| From (source file) | Anchor | Exists today? |
|---|---|---|
| `database/content/articles/taking-over-a-wordpress-site.md` | care plan for a website someone else built | yes |
| `database/content/services/wordpress.md` ("After launch") and the "06 Care" card in `wordpress.json` | website care plan | yes |
| `database/content/tools/site-audit.md` (what happens after the audit) | website care plans | yes |
| `database/content/work/kritano.md` | monthly Kritano checks on a care plan | yes |
| The Christmas checks article (week of 15 Dec) | looking after a website over Christmas | when published |

The care plans page links back to the takeover article, the free site audit and the Kritano case study.

## Questions for Chris

1. Are you in, or do you serve, the North East (Newcastle, Sunderland, Durham)? If not, the title drops the
   region and the page goes for the head term only, which is harder.
2. Which of the client server, UAT server and S3 backups are running now, and which by launch?
3. One or two sentences for "what a care plan is", and the tier names.
4. Is there a care client (or a site you look after) you can name or show, with permission?
5. Would you set up Search Console API access (see the run notes), so day 14, 28 and 90 can be read without an export?
