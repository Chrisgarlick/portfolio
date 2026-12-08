---
title: "Inherited a WordPress site? My first-hour checklist"
slug: taking-over-a-wordpress-site
excerpt: "Inherited a WordPress site? The 12 checks I run in the first hour, in order, from backups to the things that fail quietly. 7 need only the dashboard."
answer: "If you've inherited a WordPress site, spend the first hour looking rather than fixing: make sure you can undo anything, then check versions, plugins, logins, wp-config.php, hosting, speed and the things that fail quietly. That's 12 checks, and 7 of them need nothing more than the WordPress dashboard and a browser."
services:
  - wordpress
download: website-rebuild-checklist
featured_image:
  file: media/inherited-wordpress-site-desk.jpg
  alt: "A laptop on a desk at night showing the WordPress Site Health screen with five recommended improvements, next to a printed first-hour checklist of 12 checks."
seo:
  title: "Inherited a WordPress site? My first-hour checklist"
  description: "Inherited a WordPress site? The 12 checks I run in the first hour, in order, from backups to the things that fail quietly. 7 need only the dashboard."
  og_image: /og/article/taking-over-a-wordpress-site.jpg
  og_image_alt: "Inherited a WordPress site? My first-hour checklist, by Chris Garlick, over a laptop showing WordPress Site Health on a night desk."
---

You've been handed a WordPress site. Someone built it a few years ago and moved on. It still works, mostly, but it's slow, an update broke the contact form, or nobody is quite sure who has the login.

The first thing most people want to do is press "Update all". Don't, yet. An update on a site you don't understand is how a slow site becomes a broken one, and on an inherited site you can't yet tell which plugin is holding up which page.

So before I change anything on a site I take over, I spend an hour finding out what I've been handed. I look rather than fix. That hour decides whether the site needs a rescue or a rebuild, and it stops me breaking something I didn't know was there.

Here are the checks, in the order I run them, with the dashboard route for each one, so you can run most of them yourself.

![The first-hour checklist for an inherited WordPress site: 12 checks in eight groups, from a tested backup to uptime, staging and cookie consent, each with a box to tick.](/images/articles/taking-over-a-wordpress-site/first-hour-checklist.webp)

*The 12 checks on one page. [Open the checklist full size](/images/articles/taking-over-a-wordpress-site/first-hour-checklist.webp) to save or print it; the table at the end says where you run each one.*

## Before the hour: can you log in to everything?

You need two logins before any of this: an administrator account in WordPress, and the hosting account. Without the second you can't take a proper backup, and without the first you can't see much at all.

If the last developer has gone and taken the logins with them:

- **The domain.** Look up who the registrar is with a WHOIS search. If the domain is registered to the business, the registrar has a process for proving that and taking the account back.
- **The hosting.** Hosting companies do the same for the account holder. It's slower if the account is in the old developer's name, so find out whose name it's in first.
- **WordPress.** With the hosting account, you can always get back in: a new administrator through WP-CLI (`wp user create`), or a password reset through the database.

Finding out whose name the domain and hosting are in is worth doing even when everything works. It's much easier now than when the domain is about to expire.

## Can you undo anything you change?

Backups come first, because every other check is safer once I know I can undo it.

- Is there a backup outside the hosting account? A backup stored on the same server as the site goes down with the site.
- When was the last one, and does it include both the files and the database?
- Has anyone ever restored from it? A backup nobody has restored is a hope, not a backup.

If there's nothing I trust, I take my own copy before I touch anything: the database with `wp db export` and the `wp-content` folder. Five minutes on that is cheaper than explaining a lost page.

## What versions are WordPress, PHP and the plugins on?

With WP-CLI on the server, three commands tell me most of the story:

- `wp core version` for WordPress itself
- `wp plugin list` for every plugin, whether it's active, and whether an update is waiting
- `wp theme list` for the theme and any parent theme

No WP-CLI? **Dashboard > Updates** shows the same, and **Tools > Site Health** goes further: its Status tab lists what WordPress itself thinks needs attention, and **Info > Server** gives the PHP version. A PHP version that no longer gets security fixes is a common reason WordPress updates get put off: newer plugins won't install on it.

Write the versions down before you update anything. If something breaks later, that list is how you work out what changed.

## Which plugins did nobody choose on purpose?

The plugin list says a lot about a site's history. Inherited sites often have a separate plugin for each job (forms, SEO, redirects, email, backups, caching and security), often two for some of them, from as many authors, each updating on its own schedule. For each one, I ask:

- **Is it still maintained?** On WordPress.org, the "Last updated" date and "Tested up to" version tell you. Two years without an update is a warning.
- **Where did it come from?** Every premium plugin should have a licence, in the business's name. One without could be a nulled copy.
- **Does anything use it?** Deactivated plugins still sit on the server. Active ones that do the same job (two SEO plugins, three caching plugins) fight.
- **Is there a page builder?** Elementor, Divi or WPBakery shape everything else: how hard the site is to speed up, and how hard it is to move away from.

A nulled plugin is a premium plugin with its licence check stripped out, handed round for free on "free premium plugins" sites. It looks and works like the real thing, but it never gets security updates, and nulled plugins are a common way malware gets into WordPress sites. Treat any paid plugin without a licence as nulled until you know otherwise.

![The WordPress Plugins screen on wp-base: All (4), Active (2), Inactive (2), Update Available (1), then the four plugins, Akismet and Hello Dolly inactive, and a notice that a new version of Secure Custom Fields is available.](/images/articles/taking-over-a-wordpress-site/wordpress-plugins-screen.webp)

*The Plugins screen on wp-base, the WordPress starter I build sites from. Even four plugins give you something to check: two inactive ones to remove, and an update waiting.*

## Who else can log in?

**Users > All Users**, filtered to Administrator. I'm looking for:

- Admin accounts for people who've left, old agencies, or names nobody recognises
- An account called `admin`, which is the first username every bot tries
- Whether two-factor login is on for the accounts that remain

Then the same question beyond WordPress: who can log in to the hosting, the domain registrar, the DNS, Google Analytics and Search Console? Each one should be in the business's name, with someone who still works there able to get in.

## What's in wp-config.php, and on the server?

`wp-config.php` holds the database password and a handful of switches. I check:

- `WP_DEBUG` is off on the live site, so errors aren't printed to visitors
- `DISALLOW_FILE_EDIT` is set to `true`, so nobody can edit theme and plugin code from the dashboard
- The security keys and salts aren't the defaults or blank
- `DISABLE_WP_CRON`, and whether a real server cron job replaces it. If neither runs, scheduled posts and plugin tasks quietly stop.

Then file permissions (folders at 755, files at 644, `wp-config.php` tighter), and the security headers the server sends. The Network tab in your browser's developer tools shows the response headers: look for `Strict-Transport-Security`, `X-Content-Type-Options` and a `Content-Security-Policy`.

## How is it hosted and cached?

Shared hosting, a managed WordPress host and a VPS behave differently, so I check which it is before I blame WordPress for being slow.

Then the caching layers, because there are often several:

- A caching plugin (WP Rocket, W3 Total Cache, LiteSpeed Cache)
- Caching on the host itself
- A CDN in front, such as Cloudflare
- An object cache like Redis, if the host offers one

Two layers doing the same job cause the "I changed it but nothing happened" problems. I write down which layer does what before changing any of them.

## How fast is it, measured?

I run the home page and one or two busy inner pages through PageSpeed Insights. The field data at the top, from real Chrome users, matters more than the lab score underneath. Google counts a page as good when Largest Contentful Paint is 2.5 seconds or less, Interaction to Next Paint 200 milliseconds or less, and Cumulative Layout Shift 0.1 or less. I note all three, so there's a before to compare the after with.

On a copy of the site, the Query Monitor plugin shows the slow database queries and which plugin made them.

## What quietly doesn't work?

The last checks are for things that fail without telling anyone:

- **Forms and email.** Send a test through every form. WordPress sends mail through the server by default, and a lot of it lands in spam or never arrives. An SMTP plugin connected to a proper mail service, with SPF, DKIM and DMARC records on the domain, fixes most of it.
- **Uptime.** Is anything watching the site? If not, the owner finds out it's down from a customer.
- **Staging.** Is there a copy to test updates on, or does every update happen on the live site?
- **Analytics and consent.** Is tracking installed once, and does the cookie banner hold it back until someone agrees?

None of these show on the home page, which is why they get missed. The table below puts all 12 checks in one place.

## The first-hour checklist

Where each check happens, and what good looks like. Seven of them need only the WordPress dashboard and a browser.

| Check | Where | What good looks like |
|---|---|---|
| A backup outside the server | Hosting account, backup plugin | Files and database, stored elsewhere, restored at least once |
| WordPress, PHP, theme and plugin versions | Dashboard: Updates, Site Health | Written down; PHP still getting security fixes |
| Abandoned, nulled, duplicate and inactive plugins | Dashboard: Plugins | Each one maintained, licensed, used, and the only one doing its job |
| A page builder, and how much depends on it | Dashboard: Plugins, Pages | Known before anyone plans a redesign |
| Administrator accounts and two-factor login | Dashboard: Users | Only people you know, no `admin`, two-factor on |
| Hosting, domain, DNS and analytics logins | Your accounts and email | In the business's name, and you can log in |
| `wp-config.php`, cron and file permissions | Server: SFTP or the host's file manager | Debug off, file editing off, salts set, cron running |
| Security headers | Browser: developer tools | HSTS, X-Content-Type-Options and a Content-Security-Policy |
| Hosting type and every caching layer | Hosting account, dashboard | One layer per job, written down |
| Speed from real users | Browser: PageSpeed Insights | LCP, INP and CLS noted as the baseline |
| A test through every form | Browser | Every message arrives, and not in spam |
| Uptime monitoring, staging and cookie consent | Browser, hosting account | Something watching, a copy for updates, tracking waits for a yes |

For the parts anyone can see from outside, such as titles, headings, accessibility and speed, [my free site audit](/tools/site-audit) scores a page in about 30 seconds. [Kritano](/work/kritano-website-audits), the audit tool I built, runs the full set of checks across a whole site.

## Rescue or rebuild?

By the end of the hour, these are the signals I weigh:

| Leans towards rescue | Leans towards rebuild |
|---|---|
| A standard theme, or a custom one that's readable | A theme nobody can edit without breaking the layout |
| A handful of maintained plugins | Dozens of plugins, several abandoned or nulled |
| Updates are behind, but apply cleanly on staging | Updates break the site and have been put off for years |
| Slow because of images, caching or hosting | Slow because of the page builder and how pages are built |
| The content is right and the structure works | The site no longer matches what the business does |

Neither is a failure. A rescue keeps what works and fixes what doesn't. A rebuild is worth it when the foundations cost more to prop up than to replace.

If it's a rebuild, my free [website rebuild checklist](/resources/website-rebuild-checklist) covers the move itself: 28 checks from the first backup to the weeks after launch, so nothing that already works gets lost.

When I rebuild, I use a plain theme built around the site's content, edited with custom Gutenberg blocks or ACF fields, whichever suits the people who'll update it. Forms, SEO, redirects, email, backups, caching and security come from one plugin of my own rather than a separate plugin for each. The code is the client's to keep, so the next person to take it over has an easier first hour.

## What next?

Don't like what some of these checks found? That's normal for an inherited site. Have a look at [how I work on WordPress sites](/services/wordpress), or [tell me about your site](/start) and what's going wrong. A few lines is enough.

If you'd rather not look after it yourself afterwards, a care plan keeps your website hosted, updated, backed up and watched every month, with every change tested on a copy first. [Ask me about a care plan](/start) and say it's for an inherited site.
