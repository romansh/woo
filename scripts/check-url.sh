#!/usr/bin/env bash
#
# Checks that both shops can take the catalog from a URL. A local web server
# plays the role of GitHub. The shops' settings are restored on any exit.
#
# Usage: [SITES_DIR=/path/to/sites] scripts/check-url.sh

set -euo pipefail

SITES_DIR="${SITES_DIR:-/home/roman/php/run/studio}"
SITES=(shop-ua shop-us)
SKU="GRILL-100"
CATALOG="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)/catalog/products.json"
PORT="${PORT:-8899}"
URL="http://127.0.0.1:$PORT/products.json"
NAME="shared-specs-$(printf %s "$URL" | md5sum | cut -d' ' -f1)"

site_wp() {
	local site="$1"
	shift
	studio wp --path "$SITES_DIR/$site" "$@" </dev/null
}

for site in "${SITES[@]}"; do
	if grep -q SHARED_SPECS_CATALOG_URL "$SITES_DIR/$site/wp-config.php"; then
		echo "$site already uses a catalog URL, remove it first" >&2
		exit 1
	fi
done

WORK_DIR="$(mktemp -d)"
SERVER=""

stop_server() {
	if [ -n "$SERVER" ]; then
		kill "$SERVER" 2>/dev/null || true
		wait "$SERVER" 2>/dev/null || true
		SERVER=""
	fi
}

cleanup() {
	stop_server
	for site in "${SITES[@]}"; do
		if grep -q SHARED_SPECS_CATALOG_URL "$SITES_DIR/$site/wp-config.php"; then
			site_wp "$site" config delete SHARED_SPECS_CATALOG_URL --type=constant || true
		fi
		site_wp "$site" transient delete "$NAME" >/dev/null 2>&1 || true
		rm -f "$SITES_DIR/$site/wp-content/uploads/$NAME.json"
	done
	rm -r "$WORK_DIR"
}
trap cleanup EXIT
trap 'exit 130' INT TERM

FAILED=0
# Opens the product page in both shops and compares the number of grates.
expect_grates() {
	local name="$1" expected="$2" site actual

	for site in "${SITES[@]}"; do
		actual="$(curl -sS --fail --max-time 30 "${PAGES[$site]}" | tr -d '\n\t' \
			| sed -nE 's/.*class="shared-specs-grates"><th[^>]*>[^<]*<\/th><td>([^<]*)<.*/\1/p')"
		if [ "$actual" = "$expected" ]; then
			echo "  ok    $site, $name: $actual"
		else
			echo "  FAIL  $site, $name: expected '$expected', got '$actual'"
			FAILED=1
		fi
	done
}

# Publishes the catalog with another number of grates.
publish() {
	jq --arg sku "$SKU" --argjson grates "$1" '.[$sku].grates = $grates' "$CATALOG" >"$WORK_DIR/products.json"
}

# Makes the shops download the file now instead of in five minutes.
expire() {
	for site in "${SITES[@]}"; do
		site_wp "$site" transient delete "$NAME" >/dev/null
	done
}

publish 7
php -S "127.0.0.1:$PORT" -t "$WORK_DIR" >/dev/null 2>&1 &
SERVER=$!
curl -sS --fail --retry 10 --retry-connrefused --retry-delay 1 -o /dev/null "$URL"

declare -A PAGES
for site in "${SITES[@]}"; do
	PAGES[$site]="$(site_wp "$site" wc product list --sku="$SKU" --field=permalink --user=admin)"
	site_wp "$site" config set SHARED_SPECS_CATALOG_URL "$URL" --type=constant >/dev/null
done

# PHP notices a changed wp-config.php only after opcache.revalidate_freq, 2 seconds by default.
sleep 3

expect_grates "downloaded" 7
publish 8
expect_grates "not downloaded again within five minutes" 7
expire
expect_grates "updated after five minutes" 8

echo '{broken' >"$WORK_DIR/products.json"
expire
expect_grates "broken JSON, last good data" 8

stop_server
expire
expect_grates "server is down, last good data" 8

if [ "$FAILED" -ne 0 ]; then
	echo "CHECK FAILED"
	exit 1
fi

echo "CHECK PASSED"
