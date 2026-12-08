#!/usr/bin/env bash
#
# Install the repo's content on the live site, after deploy/ship.sh.
#
#   deploy/install-content.sh            services, then the articles in deploy/published-articles.txt, published
#   deploy/install-content.sh <slug>...  just these articles, published
#   deploy/install-content.sh --pages <slug>...  just these pages (e.g. privacy), published
#
# Then it refreshes the redirects cache, the page cache, robots and sitemap, and warms the cache.
# Edited an article in the admin? Export it back to the repo first, or this overwrites it.
set -euo pipefail
cd "$(dirname "$0")/.."
SERVER="${SITE_SERVER:-$(cat deploy/.server 2>/dev/null || true)}"
[[ -n "$SERVER" ]] || { echo "Set SITE_SERVER, or put the server's SSH host in deploy/.server."; exit 1; }

A='docker exec -u www-data -w /var/www/site site-php php artisan'
refresh() {
    echo "Caches, sitemap and warm-up..."
    ssh "$SERVER" "$A cache:forget cgcms:redirects && $A cms:flush-cache && $A cms:seo-files && $A cms:warm --concurrency=1"
    echo "Done."
}

if [[ "${1:-}" == "--pages" ]]; then
    shift; [[ $# -gt 0 ]] || { echo "Name the pages: --pages privacy terms"; exit 1; }
    args=""; for s in "$@"; do args="$args --slug=$s"; done
    echo "Pages ($*)..."; ssh "$SERVER" "$A site:install-content --only=pages --publish$args"
    refresh; exit 0
fi

if [[ $# -gt 0 ]]; then slugs=("$@"); else
    slugs=(); while IFS= read -r s; do [[ -z "$s" || "$s" == \#* ]] || slugs+=("$s"); done < deploy/published-articles.txt
fi
args=""; for s in "${slugs[@]}"; do args="$args --slug=$s"; done

if [[ $# -eq 0 ]]; then
    echo "Services..."; ssh "$SERVER" "$A site:install-content --only=services --publish"
fi
echo "Articles (${#slugs[@]})..."; ssh "$SERVER" "$A site:install-content --only=articles --publish$args"
refresh
