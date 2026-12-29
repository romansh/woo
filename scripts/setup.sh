#!/usr/bin/env bash
#
# Creates and fills two local WooCommerce shops in WordPress Studio.
# Safe to run again: existing sites are kept, only settings and demo content are updated.
#
# Usage: [SITES_DIR=/path/to/sites] scripts/setup.sh

set -euo pipefail

SITES_DIR="${SITES_DIR:-/home/roman/php/run/studio}"
REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
PLUGIN="shared-product-specs"
THEME="demo-shop"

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

# Installs Storefront, WooCommerce and translations, then applies shop settings.
configure_site() {
	local site="$1" locale="$2" country="$3" currency="$4"
	local currency_pos="$5" thousand_sep="$6" decimal_sep="$7" dimension_unit="$8"

	# Storefront is the parent of our theme, so it is installed but not activated.
	site_wp "$site" theme install storefront
	site_wp "$site" plugin install woocommerce --activate

	# For 30 seconds after installation WooCommerce redirects the first admin
	# request to its setup wizard. WP-CLI commands such as "plugin activate" count
	# as admin requests: they would stop silently with exit code 0.
	site_wp "$site" transient delete _wc_activation_redirect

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

# Makes a symlink from the site to a directory in the repository.
link_from_repo() {
	local source="$1" link="$2"

	if [ -e "$link" ] && [ ! -L "$link" ]; then
		echo "$link exists and is not a symlink" >&2
		return 1
	fi

	ln -sfn "$source" "$link"
}

# Links the plugin and tells it where the catalog is.
install_plugin() {
	local site="$1"

	link_from_repo "$REPO_DIR/plugin/$PLUGIN" "$SITES_DIR/$site/wp-content/plugins/$PLUGIN"
	site_wp "$site" config set SHARED_SPECS_CATALOG_PATH "$REPO_DIR/catalog/products.json" --type=constant
	site_wp "$site" plugin activate "$PLUGIN"
}

# Prepares the site for "studio preview": published copies read the catalog
# from GitHub, and logs with local paths are not uploaded.
prepare_preview() {
	link_from_repo "$REPO_DIR/plugin/shared-specs-online" "$SITES_DIR/$1/wp-content/plugins/shared-specs-online"
	site_wp "$1" plugin activate shared-specs-online
	printf 'wp-content/debug.log\nwp-content/uploads/wc-logs/\n' >"$SITES_DIR/$1/.deployignore"
}

# Links our child theme of Storefront and switches to it.
install_theme() {
	local site="$1"

	link_from_repo "$REPO_DIR/theme/$THEME" "$SITES_DIR/$site/wp-content/themes/$THEME"
	site_wp "$site" theme activate "$THEME"
}

# Checks the real state, because exit codes alone are not reliable here.
verify_site() {
	local site="$1" locale="$2" currency="$3"
	local expected="$THEME|$locale|$currency|no|active"
	local actual

	actual="$(site_wp "$site" eval 'echo implode( "|", array( get_stylesheet(), get_locale(), get_woocommerce_currency(), get_option( "woocommerce_coming_soon" ), function_exists( "shared_specs_render" ) ? "active" : "inactive" ) );')"

	if [ "$actual" != "$expected" ]; then
		echo "$site: expected $expected, got $actual" >&2
		return 1
	fi

	echo "$site is ready: $(site_wp "$site" option get home)"
}

# Does everything for one site. Arguments after the site name go to configure_site.
setup_site() {
	local site="$1"
	shift

	configure_site "$site" "$@"
	install_plugin "$site"
	prepare_preview "$site"
	install_theme "$site"

	# Categories, products, pages and the menu come from scripts/<site>.json.
	site_wp "$site" eval-file "$REPO_DIR/scripts/fill-shop.php" "$REPO_DIR/scripts/$site.json"

	verify_site "$site" "$1" "$3"
}

# Sites are created one by one, because Studio assigns a free port to each.
create_site shop-ua "Shop UA"
create_site shop-us "Shop US"

# The rest is independent, so both sites are set up in parallel.
setup_site shop-ua uk UA UAH right_space " " "," cm &
pid_ua=$!
setup_site shop-us en_US US:CA USD left "," "." in &
pid_us=$!

status=0
wait "$pid_ua" || { echo "shop-ua: setup failed" >&2; status=1; }
wait "$pid_us" || { echo "shop-us: setup failed" >&2; status=1; }
exit "$status"
