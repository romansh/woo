#!/usr/bin/env bash
#
# Checks the tablet option in both shops.
#
# 1. The price in the cart is set by the server, a price sent by the browser
#    is ignored, the choice is saved in the order.
# 2. The option is switched off in the shared catalog: both shops stop
#    offering it. The original JSON is always restored, even if the check fails.
#
# Usage: [SITES_DIR=/path/to/sites] scripts/check-cart.sh

set -euo pipefail

SITES_DIR="${SITES_DIR:-/home/roman/php/run/studio}"
SCRIPTS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
CATALOG="$(dirname "$SCRIPTS_DIR")/catalog/products.json"
SKU="GRILL-100"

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

# Reads one field of the product from the data file of the shop.
shop_value() {
	jq -r --arg sku "$SKU" --arg field "$2" '.products[] | select(.sku == $sku) | .[$field]' "$SCRIPTS_DIR/$1.json"
}

# Sets ID and URL of the product, and HOME_URL of the shop.
find_product() {
	local product

	product="$(studio wp --path "$SITES_DIR/$1" wc product list --sku="$SKU" --fields=id,permalink --format=json --user=admin </dev/null)"
	ID="$(jq -r '.[0].id' <<<"$product")"
	URL="$(jq -r '.[0].permalink' <<<"$product")"
	HOME_URL="${URL%%/product/*}"
}

# Downloads the product page and sets CHECKBOXES: how many tablet checkboxes it has.
read_page() {
	local page="$WORK_DIR/page.html"

	curl -sS --fail --max-time 30 -o "$page" "$1"
	CHECKBOXES="$(grep -c 'name="shared_specs_tablet"' "$page" || true)"
}

# Prints the image name of a cart item without the suffix WordPress may add: grill-tablet.
cart_photo() {
	jq -r --argjson item "$1" '.items[$item].images[0].src' | sed -E 's#.*/##; s#(-[0-9]+)?\.png$##'
}

# The store API returns prices in cents.
check_with_option() {
	local site="$1" label="$2" value="$3"
	local price tablet_price full cart order
	local cookies="$WORK_DIR/$site.cookies"

	echo "$site: option is in the catalog"
	price="$(shop_value "$site" price)"
	tablet_price="$(shop_value "$site" tablet_price)"
	full=$((price + tablet_price))
	find_product "$site"

	read_page "$URL"
	expect "checkbox on the page" 1 "$CHECKBOXES"

	# Two grills with the tablet and forged prices, then one without the tablet.
	curl -sS --fail -o /dev/null -b "$cookies" -c "$cookies" \
		-d "add-to-cart=$ID" -d quantity=2 -d shared_specs_tablet=1 \
		-d price=1 -d shared_specs_tablet_price=1 -d full_price=1 "$URL"
	curl -sS --fail -o /dev/null -b "$cookies" -c "$cookies" \
		-d "add-to-cart=$ID" -d quantity=1 "$URL"
	cart="$(curl -sS --fail -b "$cookies" "$HOME_URL/wp-json/wc/store/v1/cart")"

	expect "cart lines" 2 "$(jq '.items | length' <<<"$cart")"
	expect "price with tablet" "${full}00" "$(jq -r '.items[0].prices.price' <<<"$cart")"
	expect "choice in cart" "$label: $value" "$(jq -r '.items[0].item_data[0] | "\(.key // .name): \(.value)"' <<<"$cart")"
	expect "photo with tablet" grill-tablet "$(cart_photo 0 <<<"$cart")"
	expect "photo without tablet" grill-buttons "$(cart_photo 1 <<<"$cart")"
	expect "price without tablet" "${price}00" "$(jq -r '.items[1].prices.price' <<<"$cart")"
	expect "cart total" "$((full * 2 + price))00" "$(jq -r '.totals.total_items' <<<"$cart")"

	order="$(studio wp --path "$SITES_DIR/$site" eval-file "$SCRIPTS_DIR/check-order.php" "$SKU" </dev/null)"
	expect "order total" "$((full * 2))" "$(jq -r '.total' <<<"$order")"
	expect "choice in order" "$value" "$(jq -r --arg label "$label" '.meta[$label]' <<<"$order")"
}

# No checkbox, and a request that asks for the tablet anyway gets a plain grill.
check_without_option() {
	local site="$1"
	local price cart
	local cookies="$WORK_DIR/$site-off.cookies"

	echo "$site: option is switched off in the catalog"
	price="$(shop_value "$site" price)"
	find_product "$site"

	read_page "$URL"
	expect "checkbox on the page" 0 "$CHECKBOXES"

	curl -sS --fail -o /dev/null -b "$cookies" -c "$cookies" \
		-d "add-to-cart=$ID" -d quantity=1 -d shared_specs_tablet=1 "$URL"
	cart="$(curl -sS --fail -b "$cookies" "$HOME_URL/wp-json/wc/store/v1/cart")"

	expect "cart lines" 1 "$(jq '.items | length' <<<"$cart")"
	expect "price" "${price}00" "$(jq -r '.items[0].prices.price' <<<"$cart")"
	expect "choices in cart" 0 "$(jq '.items[0].item_data | length' <<<"$cart")"
}

check_with_option shop-ua "Панель керування" "Планшет"
check_with_option shop-us "Control panel" "Tablet"

echo "Switching the tablet off in JSON"
jq --arg sku "$SKU" '.[$sku].tablet = false' "$WORK_DIR/original.json" > "$CATALOG"

check_without_option shop-ua
check_without_option shop-us

if [ "$FAILED" -ne 0 ]; then
	echo "CHECK FAILED"
	exit 1
fi

echo "CHECK PASSED"
