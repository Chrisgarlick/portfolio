# OUTLINE: inherited WordPress site checklist

Stage 3, writer. From BRIEF.md and SERP.md (8 Dec 2026, one session for the 9 Dec date). One question per
section; each section's last line leads into the next.

- **Title (51 characters, keyword first):** Inherited a WordPress site? My first-hour checklist
- **Meta description (152):** Inherited a WordPress site? The 12 checks I run in the first hour, in order, from
  backups to the things that fail quietly. 7 need only the dashboard.
- **H1:** the title
- **URL:** /article/taking-over-a-wordpress-site (slug kept: content posts #19 and #42 name it)
- **Source files:** database/content/articles/taking-over-a-wordpress-site.md; images in
  database/content/media/ (hero) and public/images/articles/taking-over-a-wordpress-site/ (body), the OG in
  public/og/article/
- **Parent template:** the 30 Nov draft of the same article (its words, checks and rescue-or-rebuild table kept)

## Answer passage

If you've inherited a WordPress site, spend the first hour looking rather than fixing: make sure you can undo
anything, then check versions, plugins, logins, wp-config.php, hosting, speed and the things that fail
quietly. That's 12 checks, and 7 of them need nothing more than the WordPress dashboard and a browser.

(7 of 12 is counted from the page's own table: checks 2, 3, 4, 5, 8, 10 and 11.)

## Sections

| # | The question it answers | Words | Proof used | Last line leads into |
|---|---|---|---|---|
| intro | Why not just press "Update all"? (the belief the hook challenges) | 150 | - | the checklist graphic |
| 1 | Can you log in to everything? (the recurring "developer won't hand over" question) | 170 | - | backups |
| 2 | Can you undo anything you change? | 130 | `wp db export` | versions |
| 3 | What versions are WordPress, PHP and the plugins on? | 150 | WP-CLI, Site Health | plugins |
| 4 | Which plugins did nobody choose on purpose? | 260 | wp-base Plugins screenshot | logins |
| 5 | Who else can log in? | 120 | - | wp-config |
| 6 | What's in wp-config.php, and on the server? | 160 | constants, headers | hosting |
| 7 | How is it hosted and cached? | 110 | - | speed |
| 8 | How fast is it, measured? | 110 | Google's Core Web Vitals thresholds | quiet failures |
| 9 | What quietly doesn't work? | 150 | - | "the table below" |
| 10 | The first-hour checklist (table: check, where, what good looks like) | 300 | the save-worthy piece | the audit, then rescue or rebuild |
| 11 | Rescue or rebuild? | 250 | how Chris rebuilds (theme + one plugin) | what next |
| 12 | What next? | 80 | - | /services/wordpress, /start |

## Calls to action

- Primary: /start ("tell me about your site"), and the care plan offer in Hub's wording, also /start
  (dec_01M8EWA0P3269XXYGWYZFQF9DR, until the care plans page exists).
- Secondary: /services/wordpress, the free site audit, Kritano.

## Images

1. Hero and OG: scene3d still of a laptop on the night desk showing wp-base's real Site Health screen, beside
   the article's checklist printed as A4 (content/skills/content-month/carousels/scenes/a04/hero.mjs).
2. The checklist graphic (a04/checklist.mjs), day look, under the intro: the save-worthy piece.
3. wp-base's real Plugins screen, in section 4.

## Links

- **In:** /services/wordpress (Rescues card, "Inherited site checklist"), /how-i-work (Stage 01, "My
  first-hour checklist"), /tools/site-audit (new third card, "WordPress takeover checklist").
- **Out:** /services/wordpress, /start (twice, different anchors), /tools/site-audit, /work/kritano-website-audits.

## Structured data

Article (cg-cms ArticleBuilder) with the featured image as its ImageObject. No FAQPage: articles have no FAQ
block in cg-cms, and the searcher questions are answered as sections.
