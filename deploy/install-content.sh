#!/usr/bin/env bash
#
# Install the repo's content on the live site, after deploy/ship.sh.
#
#   deploy/install-content.sh            services, then the articles in deploy/published-articles.txt, published
#   deploy/install-content.sh <slug>...  just these articles, published
#   deploy/install-content.sh --pages <slug>...  just these pages (e.g. privacy), published
#   deploy/install-content.sh --services|--tools|--work <slug>...  the same for one service, tool or case
#        study (e.g. --services wordpress, --tools site-audit, --work chrisgarlick-com); slugs are the entries'
#        (the case study for work/kritano.json is kritano-website-audits)
#   deploy/install-content.sh --resources <slug>...  just these free guides, published, with their
#        Typeset layout (gitignored, so it goes up from this Mac, not from git)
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

# --pages, --services, --tools and --work: just these entries from that folder of database/content.
case "${1:-}" in --pages|--services|--tools|--work)
    folder="${1#--}"; shift; [[ $# -gt 0 ]] || { echo "Name them: --$folder <slug>..."; exit 1; }
    args=""; for s in "$@"; do args="$args --slug=$s"; done
    echo "$folder ($*)..."; ssh "$SERVER" "$A site:install-content --only=$folder --publish$args"
    refresh; exit 0
esac

if [[ "${1:-}" == "--resources" ]]; then
    shift; [[ $# -gt 0 ]] || { echo "Name the guides: --resources website-rebuild-checklist"; exit 1; }
    args=""; for s in "$@"; do
        [[ -f "resources/content/resources/$s/$s.json" ]] || { echo "No layout at resources/content/resources/$s/$s.json (~/dev/chris/vault restores it)."; exit 1; }
        args="$args --slug=$s"
    done
    echo "Guides ($*)..."; ssh "$SERVER" "$A site:install-content --only=resources --publish$args"
    up=/var/www/site/storage/app/layout-upload
    for s in "$@"; do
        ssh "$SERVER" "rm -rf $up && mkdir -p $up/$s"
        scp -q "resources/content/resources/$s/$s.json" "$SERVER:$up/$s/$s.json"
        ssh "$SERVER" "chown -R www-data:www-data $up && $A resources:sync-layouts storage/app/layout-upload --slug=$s; rm -rf $up"
    done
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
