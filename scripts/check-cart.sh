#!/usr/bin/env bash
#
# Checks the tablet option in both shops: the price in the cart is set by the
# server, a price sent by the browser is ignored, the choice is saved in the order.
#
# Usage: [SITES_DIR=/path/to/sites] scripts/check-cart.sh

set -euo pipefail

SITES_DIR="${SITES_DIR:-/home/roman/php/run/studio}"
SCRIPTS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
SKU="GRILL-100"

WORK_DIR="$(mktemp -d)"
trap 'rm -r "$WORK_DIR"' EXIT

FAILED=0
expect() {
	local name="$1" expected="$2" actual="$3"

	if [ "$actual" = "$expected" ]; then
		echo "  ok    $name: $actual"
	else
		echo "  FAIL  $name: expected '$expected', got '$actual'"
		FAILED=1
	fi
}

# Prices are the same as in setup.sh. The store API returns them in cents.
check_shop() {
	local site="$1" price="$2" tablet_price="$3" label="$4" value="$5"
	local full=$((price + tablet_price))
	local cookies="$WORK_DIR/$site.cookies"
	local product id url home cart order

	echo "$site"
	product="$(studio wp --path "$SITES_DIR/$site" wc product list --sku="$SKU" --fields=id,permalink --format=json --user=admin </dev/null)"
	id="$(jq -r '.[0].id' <<<"$product")"
	url="$(jq -r '.[0].permalink' <<<"$product")"
	home="${url%%/product/*}"

	# Two grills with the tablet and forged prices, then one without the tablet.
	curl -sS --fail -o /dev/null -b "$cookies" -c "$cookies" \
		-d "add-to-cart=$id" -d quantity=2 -d shared_specs_tablet=1 \
		-d price=1 -d shared_specs_tablet_price=1 -d full_price=1 "$url"
	curl -sS --fail -o /dev/null -b "$cookies" -c "$cookies" \
		-d "add-to-cart=$id" -d quantity=1 "$url"
	cart="$(curl -sS --fail -b "$cookies" "$home/wp-json/wc/store/v1/cart")"

	expect "cart lines" 2 "$(jq '.items | length' <<<"$cart")"
	expect "price with tablet" "${full}00" "$(jq -r '.items[0].prices.price' <<<"$cart")"
	expect "choice in cart" "$label: $value" "$(jq -r '.items[0].item_data[0] | "\(.key // .name): \(.value)"' <<<"$cart")"
	expect "price without tablet" "${price}00" "$(jq -r '.items[1].prices.price' <<<"$cart")"
	expect "cart total" "$((full * 2 + price))00" "$(jq -r '.totals.total_items' <<<"$cart")"

	order="$(studio wp --path "$SITES_DIR/$site" eval-file "$SCRIPTS_DIR/check-order.php" "$SKU" </dev/null)"
	expect "order total" "$((full * 2))" "$(jq -r '.total' <<<"$order")"
	expect "choice in order" "$value" "$(jq -r --arg label "$label" '.meta[$label]' <<<"$order")"
}

check_shop shop-ua 54990 6000 "Панель керування" "Планшет"
check_shop shop-us 1299 150 "Control panel" "Tablet"

if [ "$FAILED" -ne 0 ]; then
	echo "CHECK FAILED"
	exit 1
fi

echo "CHECK PASSED"
