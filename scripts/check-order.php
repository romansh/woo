<?php
/**
 * Creates an order with the tablet option, prints it as JSON and deletes it.
 * Run by check-cart.sh through "studio wp eval-file".
 */

// No emails from a test order.
add_filter( 'pre_wp_mail', '__return_true' );

wc_load_cart();
WC()->cart->empty_cart();

$_POST['shared_specs_tablet'] = '1';
WC()->cart->add_to_cart( wc_get_product_id_by_sku( $args[0] ), 2 );
WC()->cart->calculate_totals();

$order_id = WC()->checkout()->create_order( array( 'payment_method' => '' ) );
WC()->cart->empty_cart();

if ( is_wp_error( $order_id ) ) {
	WP_CLI::error( $order_id );
}

// Read the order again from the database.
wp_cache_flush();
$order = wc_get_order( $order_id );
$item  = current( $order->get_items() );

echo wp_json_encode(
	array(
		'total' => (float) $order->get_total(),
		'meta'  => (object) wp_list_pluck( $item->get_formatted_meta_data( '_', true ), 'value', 'key' ),
	),
	JSON_UNESCAPED_UNICODE
);

$order->delete( true );
