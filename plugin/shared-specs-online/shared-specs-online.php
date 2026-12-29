<?php
/**
 * Plugin Name:       Shared Product Specs: online catalog
 * Description:       Makes published copies of the shop take the catalog from GitHub.
 * Version:           0.1.0
 * Requires Plugins:  shared-product-specs
 * License:           GPL-2.0-or-later
 *
 * WordPress.com previews take neither wp-config.php nor must-use plugins from the
 * local site, so the address is set in a regular plugin. The local site keeps
 * reading the file from the disk.
 *
 * @package Shared_Product_Specs
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' !== wp_get_environment_type() && ! defined( 'SHARED_SPECS_CATALOG_URL' ) ) {
	define( 'SHARED_SPECS_CATALOG_URL', 'https://raw.githubusercontent.com/romansh/woo/main/catalog/products.json' );
}
