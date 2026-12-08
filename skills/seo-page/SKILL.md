---
name: seo-page
description: Make one page that ranks on chrisgarlick.com (or a client's site later), in stages with gates, recorded as a Hub run that stops for Chris - a brief from real data (Search Console, Google's top 10 via Serper, what Chris can honestly offer and prove, the pages that will link in), a read of the top 10 (KEEP what wins, MAKE OURS what only Chris can show), an outline then the page as real source in the repo with a two-sentence answer passage under the title, Kritano and raw-HTML checks, a fresh-session editor at phone width, two repair rounds at most, then the links in and the day 14, 28 and 90 Search Console log. Use when asked to "make a page for X", "SEO page for website care plans", "a page that ranks for...", "pattern pages for <trade> in <town>", "do the next variant of the care plan page", or to carry one on ("pick up the care plans SEO run", "it's been 14 days, check the page"). Needs the hub MCP server.
---

# An SEO page, in stages with gates

One page, one search intent. Each stage has its own file and its own pass condition, and Chris approves the
gates in Hub; you never do. The method is post 8 (`~/dev/chris/board/post_8.md`) and post 1's patterns.

**Never:** invent a volume, number, client, test or feature (rul_01M8EJW20P62, rul_01M983MB6EXE); copy any
one result; write before the brief is approved; price someone else's product without the date checked;
publish or deploy (Chris does). **Always:** real data with its source and date, the Hub voice, two fix rounds
then ask (`_studio` practice/agent-working-rules.md), review the real page, not a summary.
Runs stay short (Chris reads them on his phone): a one-line `summary`, `notes` of at most 3 short lines, no ids,
versions or layout detail; at a checkpoint, `decisions` (one line each, with your `recommended` answer) and
`next_up`; then follow `get_run`'s `next.decided`.

## Where things live

- **A page's working files:** `~/dev/chris/portfolio/seo/<slug>/` - `BRIEF.md`, `SERP.md`, `OUTLINE.md`,
  `CHECKS.md`, `review/` (editor rounds, phone screenshots), `LOG.md`, `data/` (Serper answers). **Committed**:
  they're not secret, git gives each page its history (why the title changed, what the 14-day figures were),
  a new Mac gets them back with `./up`, and `deploy/ship.sh` refuses untracked files anyway. Nothing in
  `seo/` is served. Templates: `templates/`. A client site: the same folder in its own repo.
- **The page itself** (portfolio, cg-cms content installed by `php artisan site:install-content`):
  - service page: `database/content/services/<slug>.md` (frontmatter: title, slug, summary, seo_title,
    seo_description; body in Markdown) plus `<slug>.json` (the kit sections: hero, splits, FAQ). Copy the
    nearest existing service as the parent template, and compare with it at the end.
  - article: `database/content/articles/<slug>.md` (title, slug, excerpt, services, seo_title, seo_description).
  - a page in a section (`/industries/...`): `database/content/pages/<slug>.json` plus its `config/site.php`
    `pages` entry (path, section).
  - Then the relevant tests (`tests/`) and `vendor/bin/pint --dirty` if PHP changed.
- **Data:** `bin/serp "<query>" seo/<slug>/data` (Google UK top 10 through Serper; the key is read from
  `~/dev/chris/scout/.env`, never printed). Search Console: no API access yet, so ask Chris for an export
  (Performance, last 3 or 12 months, filtered to the page or query) or use the newest
  `chrisgarlick.com-Performance-on-Search-*` folder and say its date. No volume or difficulty source:
  say "not known" and judge winnability from the top 10.

## Starting (or picking up)

1. **Picking up?** `list_runs` (hub) for the client, then `get_run`: its `next` says the step and any feedback.
   Read the page's folder; don't redo finished stages.
2. **New:** `lessons` (hub, query "seo page"), `client_context` for the client, its `writing-rules.md` and
   `voice.md`, and any Board page card for this page (the rebuild board has one per service page).
3. `start_run` (hub), title "<site>: SEO page, <keyword>", these steps (`other` is the repo):

| # | App | Step | Checkpoint |
|---|---|---|---|
| 1 | hub | Strategist: BRIEF.md | yes |
| 2 | other | Results-page analyst: SERP.md | yes |
| 3 | other | Writer: OUTLINE.md, the page as source, the links in, Hub `check` | |
| 4 | other | Technical check: Kritano and raw HTML, CHECKS.md | |
| 5 | other | Editor: fresh subagent at phone width plus raw HTML, top three defects | |
| 6 | other | Repair: smallest fixes, two rounds at most, ready to publish | yes |
| 7 | other | Chris publishes; LOG.md with the links in and the day 14, 28 and 90 checks | |

Commit each stage's files as it finishes (`seo/<slug>: brief`, ...), no Co-Authored-By trailer.

## 1. Strategist (stop for Chris)

From `templates/BRIEF.md`. Real data only: Search Console for the query and the nearest pages, the top 10
(`bin/serp` for the keyword), Hub for the offer and proof. It says:
- what the searcher wants, in one sentence, and the page type that wins today (tool, list, guide, service
  page), from the live results;
- winnability: who ranks, whether the exact phrase is in their titles, what type of pages they are. A
  low-authority site goes for long-tail phrases missing from the top 10's titles; skip it when it's all big brands;
- what Chris can honestly offer, from Hub's docs and decisions. If he doesn't do it, say so and **stop**;
- the proof he has (with where it is) and what's missing, as questions, never filled in;
- the 3 to 5 pages that will link in, with their anchors.

`update_run` step 1 done with the review: the keyword choice, go or stop, the missing proof.

## 2. Results-page analyst (stop for Chris)

From `templates/SERP.md`. `bin/serp` for the keyword and 3 close variants (4 credits in all), then open the
leading pages (WebFetch) for type, length, recurring H2s, the first screen, proof and prices (dated). Look
for an AI Overview by hand on google.co.uk (Serper rarely returns it); write "not checked" if you can't.
Writes **KEEP** (what several winners share) and **MAKE OURS** (what only Chris can show), the gaps, and a
draft title. Never copy one result's structure or words.

## 3. Writer

- `OUTLINE.md` from the template: one question per section with a word budget, each section's last line
  leading into the next, the call to action, the links.
- The **answer passage** directly under the title: about two sentences that answer the query on their own,
  with a number or a step (x-posts-summary 2.4). It's what AI answers quote.
- Then the page as **real source** in the right place (above), each part (title, intro, sections, FAQ,
  schema) its own field so it can change on its own. Proof only from BRIEF.md; a missing fact is a marked
  placeholder ("[Care client to name]") that stage 6 can't pass.
- **Links in:** edit the 3 to 5 source pages from the brief: a sentence inside their text with the anchor,
  never a menu or footer, no anchor shared with another page. The new page links back.
- `check` (hub) on every word: fix every hard violation; Chris's voice (first person singular, British
  spelling, no em dashes, no hype or virtue words, no "not X but Y").

## 4. Technical check

`checks.md`: install the page into the local database, run Kritano (`kritano scan` from the homepage with
`--keyword` and `--mobile`), then `bin/rawcheck --links-in` as the fallback for what Kritano doesn't cover yet.
Write CHECKS.md: each failure with the HTML line that proves it. Fix technical failures (template, schema,
title length); never change wording to pass a check, and never delete or loosen a check.

## 5. Editor

A **fresh subagent** (Agent tool) with `editor-prompt.md` filled in, and only BRIEF.md, SERP.md and the page's
URL: no outline, no notes. It looks at the page at phone width (`bin/phone`), reads the raw HTML, scores it,
and returns the top three defects (where, the problem quoted, why it matters, the smallest fix, what to keep),
plus the comparison with the parent template if the page was copied. Save it as `review/round-<n>.md`.

## 6. Repair (stop for Chris before publishing)

The smallest fix for each defect, keeping everything listed under Keep; re-check the changed section and its
neighbours (stage 4's checks, then a new editor round). **Two rounds, then stop and ask** with what was tried.
When it passes: commit, `update_run` step 6 done with the review (the local URL, CHECKS.md, the last review,
the links in, any placeholders left). Chris publishes and deploys (`deploy/ship.sh`, `site:install-content`
on the server); you never do.

## 7. Log

When Chris says it's live: `templates/LOG.md` as `seo/<slug>/LOG.md` with the date, the links in (each source,
anchor and commit) and the due dates for day 14 (impressions), 28 (position) and 90 (judge: keep, retitle or
rework). Re-run `bin/rawcheck` on the live URL. `update_run` step 7 done; the run stays open until day 90, or
finish it and pick the log up on the due dates ("it's been 14 days, check the care plans page"). Any change
afterwards is one thing at a time, dated in LOG.md, and left 90 days (post 1's Monday loop, 2.7).

## Pattern pages (one template, many variants)

For searches with a variable: "websites for <trade> in <town>", "<service> for <industry>", "<CMS> to <CMS>
migration", "website care plan for <industry>".
1. **The first variant is built by hand** through all seven stages and polished. Its source is the parent template.
2. **Each later variant** gets its own run, BRIEF.md and SERP.md (its own top 10: the variable changes who
   ranks), then copies the parent's source and fills it. Stages 4 to 7 as normal.
3. **Its own real proof:** a client in that trade or town, a screenshot, a Kritano score of a real site. No
   proof, no page: a variant without anything only Chris can show is a doorway page. Never reuse the parent's
   proof as if it were the variant's.
4. **Compare with the parent** (rul_01M983MBE4AB): block by block, list what the copy lost (a form, a section,
   a link, schema) and what it kept that's wrong (the parent's town, trade or client). The editor does this too.
5. Variants link to each other only where it helps the reader, each with its own anchor.
6. Check the variants have buyers: if the top 10 for a variant shows no service pages (only directories or
   nothing local), the search may have no buyers; say so in the brief before building it.

## When something surprises you

`log_lesson` (hub, app `other`, tool `seo-page`): a check that misfired, a data source that failed, a step that
needed a workaround. Once a mistake repeats, make it a rule, a template line or a check here.
