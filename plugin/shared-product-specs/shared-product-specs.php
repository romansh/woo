<?php
/**
 * Plugin Name:       Shared Product Specs
 * Description:       Shows product specs from a JSON catalog shared by several WooCommerce shops.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * License:           GPL-2.0-or-later
 * Text Domain:       shared-product-specs
 * Domain Path:       /languages
 *
 * @package Shared_Product_Specs
 */

// Stop if the file is opened directly instead of being loaded by WordPress.
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-shared-specs-catalog.php';
require_once __DIR__ . '/includes/cache.php';
require_once __DIR__ . '/includes/units.php';
require_once __DIR__ . '/includes/display.php';

/**
 * Loads translations from the plugin's own languages directory.
 */
function shared_specs_load_textdomain(): void {
	load_plugin_textdomain( 'shared-product-specs', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'shared_specs_load_textdomain' );

// Priority 25 puts the block between the short description (20) and the cart button (30).
add_action( 'woocommerce_single_product_summary', 'shared_specs_render', 25 );
