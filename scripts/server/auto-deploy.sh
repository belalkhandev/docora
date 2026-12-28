#!/usr/bin/env bash
# Puts the newest tested commit of `main` on this server. Run when GitHub pings
# /deploy-check (docora-deploy.path), and every ten minutes in case a ping got lost (docora-deploy.timer).
# The new version is built beside the live site. The live site changes only when that build worked,
# and goes back to the old files when the switch fails. Database changes are not taken back.
set -Eeuo pipefail

REPO="${DEPLOY_REPO:-belalkhandev/docora}"
BRANCH="${DEPLOY_BRANCH:-main}"
LIVE="${DEPLOY_LIVE:-/var/www/docora}"
HOME_DIR="${DEPLOY_HOME:-/var/lib/docora-deploy}"
REMOTE="${DEPLOY_REMOTE:-https://github.com/$REPO.git}"
CHECKS="${DEPLOY_CHECKS:-tests code-style supply-chain-scan}"

NEXT="$HOME_DIR/next"
PREVIOUS="$HOME_DIR/previous"
FAILED="$HOME_DIR/failed"

# Not optimize:clear: that also empties the cache table, with its locks and limits.
forget() { rm -f bootstrap/cache/*.php; php artisan view:clear; }
say() { echo "$(date '+%F %T') $*"; }

exec 9>"$HOME_DIR/lock"
flock -n 9 || exit 0

new="$(git ls-remote "$REMOTE" "refs/heads/$BRANCH" | cut -f1)"
old="$(git -C "$LIVE" rev-parse HEAD)"
[ -n "$new" ] || { say "Could not read $BRANCH"; exit 1; }
[ "$new" != "$old" ] || exit 0
[ "$new" != "$(cat "$FAILED" 2>/dev/null || true)" ] || exit 0

if [ -z "${DEPLOY_SKIP_CHECKS:-}" ]; then
    # GitHub repeats an old answer for a minute, so "waiting" right after a ping can be out of date. Look again.
    for try in 1 2 3 4 5 6; do
        [ "$try" = 1 ] || sleep 25
        results="$(curl -fsS -m 20 -H 'Accept: application/vnd.github+json' \
            "https://api.github.com/repos/$REPO/commits/$new/check-runs?per_page=100")"
        verdict="$(CHECKS="$CHECKS" python3 -c '
import json, os, sys
latest = {}
for run in sorted(json.load(sys.stdin)["check_runs"], key=lambda run: run["id"]):
    latest[run["name"]] = run["conclusion"] or "waiting"
wanted = [latest.get(name, "waiting") for name in os.environ["CHECKS"].split()]
print("waiting" if "waiting" in wanted else "passed" if set(wanted) == {"success"} else "failed")
' <<<"$results")"
        [ "$verdict" = waiting ] || break
    done
    [ "$verdict" != waiting ] || exit 0
    if [ "$verdict" = failed ]; then
        say "Not deployed: the checks of ${new:0:7} failed"
        echo "$new" >"$FAILED"
        exit 1
    fi
fi

git -C "$LIVE" diff --quiet HEAD || { say "Not deployed: files were changed by hand in $LIVE"; exit 1; }

say "Building ${new:0:7}"
stage=build
switched=
stopped() {
    trap - ERR
    say "Deploy of ${new:0:7} failed ($stage)"
    echo "$new" >"$FAILED"
    if [ -n "$switched" ]; then
        say "Putting ${old:0:7} back"
        git -C "$LIVE" reset -q --hard "$old" || true
        rsync -a --delete "$PREVIOUS/vendor/" "$LIVE/vendor/" || true
        rsync -a --delete "$PREVIOUS/build/" "$LIVE/public/build/" || true
        cd "$LIVE" || exit 1
        forget || true
        php artisan optimize || true
        php artisan up || true
    fi
    exit 1
}
trap stopped ERR

[ -d "$NEXT/.git" ] || git clone -q --branch "$BRANCH" "$REMOTE" "$NEXT"
git -C "$NEXT" fetch -q "$REMOTE" "$BRANCH"
git -C "$NEXT" reset -q --hard "$new"
cd "$NEXT"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress --no-scripts
# The checks that scan the files run on GitHub and again inside the build.
CI=true pnpm install --frozen-lockfile --ignore-scripts
pnpm run build
[ -s public/build/manifest.json ]

stage=switch
git -C "$LIVE" fetch -q "$REMOTE" "$BRANCH"
mkdir -p "$PREVIOUS"
rsync -a --delete "$LIVE/vendor/" "$PREVIOUS/vendor/"
rsync -a --delete "$LIVE/public/build/" "$PREVIOUS/build/"

cd "$LIVE"
switched=1
php artisan down --retry=15 --render=errors::503
git reset -q --hard "$new"
rsync -a --delete "$NEXT/vendor/" vendor/
rsync -a --delete "$NEXT/public/build/" public/build/
forget
php artisan package:discover
stage=migrate
php artisan migrate --force
stage=start
php artisan optimize
php artisan up
php artisan queue:restart
php artisan reverb:restart
trap - ERR
rm -f "$FAILED"
say "Live: ${new:0:7}"
