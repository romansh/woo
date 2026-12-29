#!/usr/bin/env bash
#
# Main check: changes the number of grates in the JSON catalog and makes sure
# that both shops show the new number, while price and label stay the same.
# The original JSON is always restored, even if the check fails.
#
# Usage: [SITES_DIR=/path/to/sites] scripts/check.sh

set -euo pipefail

SITES_DIR="${SITES_DIR:-/home/roman/php/run/studio}"
SITES=(shop-ua shop-us)
SKU="GRILL-100"
CATALOG="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)/catalog/products.json"

WORK_DIR="$(mktemp -d)"
cp -p "$CATALOG" "$WORK_DIR/original.json"

# Runs on any exit: success, failure or Ctrl+C.
restore_catalog() {
	cp -p "$WORK_DIR/original.json" "$CATALOG"
	rm -r "$WORK_DIR"
	echo "Original JSON restored."
}
trap restore_catalog EXIT
trap 'exit 130' INT TERM

# Prints the text of the first element that matches an XPath query.
page_value() {
	php -r '
		$dom = new DOMDocument();
		@$dom->loadHTML( "<?xml encoding=\"UTF-8\">" . file_get_contents( $argv[1] ) );
		$nodes = ( new DOMXPath( $dom ) )->query( $argv[2] );
		echo $nodes->length ? trim( $nodes->item( 0 )->textContent ) : "";
	' "$1" "$2"
}

# Downloads the product page and sets PRICE, LABEL and GRATES.
read_page() {
	local page="$WORK_DIR/page.html"

	curl --silent --show-error --fail --max-time 30 --output "$page" "$1"
	PRICE="$(page_value "$page" '//p[@class="price"]')"
	LABEL="$(page_value "$page" '//tr[@class="shared-specs-grates"]/th')"
	GRATES="$(page_value "$page" '//tr[@class="shared-specs-grates"]/td')"
}

# Compares two values and remembers the failure.
FAILED=0
expect() {
	local name="$1" expected="$2" actual="$3"

	if [ -n "$actual" ] && [ "$actual" = "$expected" ]; then
		echo "  ok    $name: $actual"
	else
		echo "  FAIL  $name: expected '$expected', got '$actual'"
		FAILED=1
	fi
}

declare -A URLS PRICES LABELS

old_grates="$(jq --arg sku "$SKU" '.[$sku].grates' "$CATALOG")"
new_grates=$((old_grates + 1))

for site in "${SITES[@]}"; do
	echo "$site: before the change"
	URLS[$site]="$(studio wp --path "$SITES_DIR/$site" wc product list --sku="$SKU" --field=permalink --user=admin </dev/null)"
	read_page "${URLS[$site]}"
	PRICES[$site]="$PRICE"
	LABELS[$site]="$LABEL"
	echo "  price: $PRICE, label: $LABEL"
	expect "grates" "$old_grates" "$GRATES"
done

echo "Changing grates in JSON: $old_grates -> $new_grates"
jq --arg sku "$SKU" --argjson grates "$new_grates" '.[$sku].grates = $grates' "$WORK_DIR/original.json" > "$CATALOG"

for site in "${SITES[@]}"; do
	echo "$site: after the change"
	read_page "${URLS[$site]}"
	expect "grates" "$new_grates" "$GRATES"
	expect "price" "${PRICES[$site]}" "$PRICE"
	expect "label" "${LABELS[$site]}" "$LABEL"
done

if [ "$FAILED" -ne 0 ]; then
	echo "CHECK FAILED"
	exit 1
fi

echo "CHECK PASSED"
