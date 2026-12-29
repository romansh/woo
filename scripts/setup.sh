#!/usr/bin/env bash
#
# Creates and fills two local WooCommerce shops in WordPress Studio.
# Safe to run again: existing sites are kept, only settings and the product are updated.
#
# Usage: [SITES_DIR=/path/to/sites] scripts/setup.sh

set -euo pipefail

SITES_DIR="${SITES_DIR:-/home/roman/php/run/studio}"
SKU="GRILL-100"
REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
PLUGIN="shared-product-specs"

# Runs WP-CLI inside one site: site_wp shop-ua plugin list
site_wp() {
	local site="$1"
	shift
	studio wp --path "$SITES_DIR/$site" "$@" </dev/null
}

# Creates the site if it does not exist yet, otherwise just starts it.
create_site() {
	local site="$1" name="$2"

	if [ -d "$SITES_DIR/$site" ]; then
		studio start --path "$SITES_DIR/$site" --skip-browser --skip-log-details </dev/null
	else
		studio create --path "$SITES_DIR/$site" --name "$name" --php 8.3 --skip-browser --skip-log-details </dev/null
		studio config set --path "$SITES_DIR/$site" --debug-log </dev/null
	fi

	# The plugin and the catalog live outside the site directory.
	local access
	access="$(studio config get file-access --path "$SITES_DIR/$site" </dev/null)"
	if [[ "$access" != *all-files* ]]; then
		echo "$site: file-access must be all-files, got: $access" >&2
		return 1
	fi
}

# Installs the theme, WooCommerce and translations, then applies shop settings.
configure_site() {
	local site="$1" locale="$2" country="$3" currency="$4"
	local currency_pos="$5" thousand_sep="$6" decimal_sep="$7" dimension_unit="$8"

	# The theme goes first: the first WP-CLI command after WooCommerce activation
	# may stop silently with exit code 0.
	site_wp "$site" theme install storefront --activate
	site_wp "$site" plugin install woocommerce --activate
	site_wp "$site" option get woocommerce_version || true

	# English is built into WordPress: no files to install, WPLANG stays empty.
	if [ "$locale" = "en_US" ]; then
		site_wp "$site" option update WPLANG ""
	else
		site_wp "$site" language core install "$locale"
		site_wp "$site" language plugin install woocommerce "$locale"
		site_wp "$site" language theme install storefront "$locale"
		site_wp "$site" option update WPLANG "$locale"
	fi

	site_wp "$site" option update woocommerce_default_country "$country"
	site_wp "$site" option update woocommerce_currency "$currency"
	site_wp "$site" option update woocommerce_currency_pos "$currency_pos"
	site_wp "$site" option update woocommerce_price_thousand_sep "$thousand_sep"
	site_wp "$site" option update woocommerce_price_decimal_sep "$decimal_sep"
	site_wp "$site" option update woocommerce_price_num_decimals 2

	# The plugin shows US units when the shop measures products in inches.
	site_wp "$site" option update woocommerce_dimension_unit "$dimension_unit"

	# New shops are hidden behind a "coming soon" page by default.
	site_wp "$site" option update woocommerce_coming_soon no

	site_wp "$site" rewrite structure '/%postname%/'
}

# Links the plugin from the repository and tells it where the catalog is.
install_plugin() {
	local site="$1"
	local link="$SITES_DIR/$site/wp-content/plugins/$PLUGIN"

	if [ -e "$link" ] && [ ! -L "$link" ]; then
		echo "$link exists and is not a symlink" >&2
		return 1
	fi

	ln -sfn "$REPO_DIR/plugin/$PLUGIN" "$link"
	site_wp "$site" config set SHARED_SPECS_CATALOG_PATH "$REPO_DIR/catalog/products.json" --type=constant
	site_wp "$site" plugin activate "$PLUGIN"
}

# Uploads an image once and prints its ID.
image_id() {
	local site="$1" name="$2"
	local id

	id="$(site_wp "$site" post list --post_type=attachment --post_status=inherit --name="$name" --field=ID)"

	if [ -z "$id" ]; then
		id="$(site_wp "$site" media import "$REPO_DIR/images/$name.png" --porcelain)"
	fi

	echo "$id"
}

# Creates the product, or updates it if the SKU already exists.
save_product() {
	local site="$1" name="$2" slug="$3" price="$4" tablet_price="$5" description="$6"
	local id buttons_image tablet_image

	buttons_image="$(image_id "$site" grill-buttons)"
	tablet_image="$(image_id "$site" grill-tablet)"

	local fields=(
		--name="$name"
		--slug="$slug"
		--regular_price="$price"
		--short_description="$description"
		--meta_data="[{\"key\":\"shared_specs_tablet_price\",\"value\":\"$tablet_price\"}]"
		--images="[{\"id\":$buttons_image},{\"id\":$tablet_image}]"
		--status=publish
		--user=admin
	)

	id="$(site_wp "$site" wc product list --sku="$SKU" --field=id --user=admin)"

	if [ -n "$id" ]; then
		site_wp "$site" wc product update "$id" "${fields[@]}"
	else
		site_wp "$site" wc product create --sku="$SKU" "${fields[@]}"
	fi
}

# Checks the real state, because exit codes alone are not reliable here.
verify_site() {
	local site="$1" locale="$2" currency="$3"
	local expected="storefront|$locale|$currency|no|active"
	local actual

	actual="$(site_wp "$site" eval 'echo implode( "|", array( get_template(), get_locale(), get_woocommerce_currency(), get_option( "woocommerce_coming_soon" ), function_exists( "shared_specs_render" ) ? "active" : "inactive" ) );')"

	if [ "$actual" != "$expected" ]; then
		echo "$site: expected $expected, got $actual" >&2
		return 1
	fi

	echo "$site is ready:"
	site_wp "$site" wc product list --sku="$SKU" --fields=id,sku,name,regular_price,permalink --user=admin
}

setup_ua() {
	configure_site shop-ua uk UA UAH right_space " " "," cm
	install_plugin shop-ua
	save_product shop-ua "Газовий гриль Приклад 100" gazovyi-hryl-pryklad-100 54990 6000 \
		"Вигаданий гриль для демонстрації."
	verify_site shop-ua uk UAH
}

setup_us() {
	configure_site shop-us en_US US:CA USD left "," "." in
	install_plugin shop-us
	save_product shop-us "Example 100 Gas Grill" example-100-gas-grill 1299 150 \
		"A fictional grill for demonstration."
	verify_site shop-us en_US USD
}

# Sites are created one by one, because Studio assigns a free port to each.
create_site shop-ua "Shop UA"
create_site shop-us "Shop US"

# The rest is independent, so both sites are filled in parallel.
setup_ua &
pid_ua=$!
setup_us &
pid_us=$!

status=0
wait "$pid_ua" || { echo "shop-ua: setup failed" >&2; status=1; }
wait "$pid_us" || { echo "shop-us: setup failed" >&2; status=1; }
exit "$status"
