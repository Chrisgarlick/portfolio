# SERP: inherited WordPress site checklist

Stage 2, results-page analyst. Read 8 Dec 2026 on google.co.uk (Serper, gl=gb; raw answers in `data/`), plus
six of the leading pages opened (pressrefit.co.uk returned 404; Reddit couldn't be fetched). No result is
copied: KEEP is what the winners share, never one page's wording or structure.

## The four searches

| Search | Phrase in titles | Who ranks (types) | AI Overview |
|---|---|---|---|
| inherited wordpress site checklist | 0 of 9 | small dev and agency blogs, Medium, dev.to, Reddit, wpbeginner | not checked (Serper doesn't return it; no signed-out browser look in this session) |
| wordpress website takeover checklist | 0 of 9 | handover checklists: wpforms, agency blogs (pressrefit, thrivewp, nivo, informatix, raidboxes), elegantthemes (2018) | not checked |
| inherited a wordpress website | 2 of 10 | forums (2 Reddit, 2 Quora, Facebook), small blogs, two videos | not checked |
| taking over a wordpress site | 6 of 7 ("wordpress site") | migration guides (managewp, hubspot, educba): **a different intent** | not checked |

## The top 10 for "inherited wordpress site checklist"

| # | Domain | Type | Words | H2s that recur | Above the fold | Proof shown | Prices |
|---|---|---|---|---|---|---|---|
| 1 | awesometechtraining.com | guide | ~4,500 | access, hosting and domain, backups, updates, plugins, page builders, performance | answers at once | named tools, Core Web Vitals thresholds | none |
| 2 | framethepixel.com | guide by time (day one, week one, weeks 2 to 4) + pitch | ~2,800 | accounts, own backup, audit, security, old developer won't hand over, FAQ | answers at once | Patchstack figures, named tools | cost H2 without figures |
| 3 | amiriqbalmcs.com | guide | ~1,100 | access, out of date, backups, modified code, email, speed | one-sentence answer | wp-admin paths, code greps | none |
| 4 | dev.to | guide for owners | ~1,200 | seven things to track down, keep/fix/hand off, one-page checklist | partly | none | none |
| 5 | medium.com | 17-point list | not opened | - | - | - | - |
| 6 | wpbeginner.com | 11 steps | ~3,500 | passwords, backups, roles, scans, staging, clean-up, FAQ | no (starts with challenges) | screenshots, mostly own or affiliate tools | none |
| 7 | reddit.com r/webdev | forum | - | "is production the only copy", mu-plugins, functions.php | - | - | - |
| 8 | thrivewp.com | handover checklist | not opened | domain and DNS, hosting, licences, analytics | - | - | - |
| 9 | mouritech.com | guide (2024) | not opened | - | - | - | - |

Ages: four of the nine are dated Sept to Dec 2026. Images: none, an author photo, stock-style photos
(framethepixel), or wp-admin screenshots (wpbeginner).

People also ask / related searches: none returned by Serper. Questions that recur in the pages' own FAQs:
what to do first; the developer disappeared or won't hand over, how do I get it back; how do I know it's
safe; do I need new plugin licences; what it costs; how long it takes; will it hurt SEO.

## KEEP (what already wins, shared by several results)

- The answer in the first sentence: access, then a backup, then look before changing anything.
- One H2 per step, with short bullet lists; 1,100 to 4,500 words, most 2,000 to 3,500.
- Access and accounts early: domain, hosting, the email that receives password resets, admin users.
- Backups, versions and updates, plugins (abandoned, nulled, licences), security, speed, analytics.
- A section on what to do when you can't get the logins.

## MAKE OURS (what only Chris can show)

- An order with a reason (can I undo it first), in **one hour**, and a rescue-or-rebuild verdict at the end.
- WP-CLI commands next to the dashboard route for each check (only one result shows any commands).
- A save-worthy table nobody has: each check, **where you do it** (dashboard, browser, hosting, server) and
  what good looks like, so an owner can see what they can run themselves.
- A printable checklist graphic made from that table, and a real WordPress admin (wp-base, his own starter)
  in a 3D still, instead of stock photos.
- The rescue-or-rebuild table, and how he rebuilds (a plain theme and one plugin of his own).
- No prices (writing rule), and no invented case: nobody else shows a real takeover either, and the page
  doesn't pretend to.

## Gaps in the top 10

- No printable or downloadable checklist on the topic.
- Nobody says which checks need a developer and which an owner can run.
- Email deliverability (SPF, DKIM, DMARC), WordPress cron and caching layers get little or no space.
- Nobody ends with a verdict: keep and fix, or rebuild.

## The title to beat

The titles start with "Inherited a WordPress Site?", "What to Check When You Inherit...", "A complete
WordPress checklist for taking over...". Ours: **Inherited a WordPress site? My first-hour checklist**
(51 characters, keyword first).

## What this means for the outline

- Length: 1,800 to 2,300 words. Format: a checklist guide in the order of the hour. First screen: the answer
  passage with the order and the number of checks.
- Must answer: what first; what can I check myself; what if I can't log in; is it safe; rescue or rebuild.
- Must not: copy any one result, invent a number or a case, show a price, name a client.
- FAQ: none as a separate section. The articles have no FAQ structured data in cg-cms (only Article), and the
  recurring questions are answered as sections instead.
