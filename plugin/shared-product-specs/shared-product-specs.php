<?php
/**
 * Plugin Name:       Shared Product Specs
 * Description:       Shows product specs from a JSON catalog shared by several WooCommerce shops.
 * Version:           0.5.1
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
require_once __DIR__ . '/includes/remote.php';
require_once __DIR__ . '/includes/cache.php';
require_once __DIR__ . '/includes/units.php';
require_once __DIR__ . '/includes/display.php';
require_once __DIR__ . '/includes/tablet-option.php';

/**
 * Loads translations from the plugin's own languages directory.
 */
function shared_specs_load_textdomain(): void {
	load_plugin_textdomain( 'shared-product-specs', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'shared_specs_load_textdomain' );

// Priority 25 puts the block between the short description (20) and the cart button (30).
add_action( 'woocommerce_single_product_summary', 'shared_specs_render', 25 );

// Tablet option: product page, cart, order.
add_action( 'woocommerce_before_add_to_cart_button', 'shared_specs_render_tablet_option' );
add_action( 'wp_enqueue_scripts', 'shared_specs_enqueue_assets' );
add_filter( 'woocommerce_add_cart_item_data', 'shared_specs_add_tablet_to_cart', 10, 2 );
add_action( 'woocommerce_before_calculate_totals', 'shared_specs_set_cart_prices' );
add_action( 'woocommerce_before_calculate_totals', 'shared_specs_set_cart_images' );
add_filter( 'woocommerce_get_item_data', 'shared_specs_show_tablet_in_cart', 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', 'shared_specs_save_tablet_in_order', 10, 3 );
