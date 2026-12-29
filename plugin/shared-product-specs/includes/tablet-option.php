<?php
/**
 * Optional upgrade: a tablet instead of buttons on the control panel.
 *
 * The shared catalog tells whether the model exists with a tablet.
 * Each shop sets its own price for it, in the product meta.
 * The browser only tells whether the option is selected.
 *
 * @package Shared_Product_Specs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the extra price of the tablet in this shop.
 *
 * @param WC_Product $product Product.
 * @return float Zero if the shop has not set a price.
 */
function shared_specs_get_tablet_price( WC_Product $product ): float {
	return max( 0, (float) $product->get_meta( 'shared_specs_tablet_price' ) );
}

/**
 * Tells whether the tablet can be offered for this product.
 *
 * Two things are needed: the shop has a price for the tablet,
 * and the shared catalog says the model exists with one.
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function shared_specs_has_tablet_option( WC_Product $product ): bool {
	if ( ! shared_specs_get_tablet_price( $product ) ) {
		return false;
	}

	$specs = shared_specs_get_for_product( $product );

	return ! empty( $specs['tablet'] );
}

/**
 * Prints the checkbox and the total inside the "add to cart" form.
 */
function shared_specs_render_tablet_option(): void {
	$product = wc_get_product( get_the_ID() );

	if ( ! $product || ! shared_specs_has_tablet_option( $product ) ) {
		return;
	}

	// Prices as the customer sees them, with or without tax.
	$base_price  = wc_get_price_to_display( $product );
	$extra_price = wc_get_price_to_display( $product, array( 'price' => shared_specs_get_tablet_price( $product ) ) );

	// Everything the script needs to format a price like WooCommerce does.
	$price_format = array(
		'template'  => html_entity_decode( sprintf( get_woocommerce_price_format(), get_woocommerce_currency_symbol(), '{amount}' ) ),
		'decimals'  => wc_get_price_decimals(),
		'decimal'   => wc_get_price_decimal_separator(),
		'thousands' => wc_get_price_thousand_separator(),
	);
	?>
	<div class="shared-specs-options">
		<label>
			<input type="checkbox" name="shared_specs_tablet" value="1">
			<?php esc_html_e( 'Tablet instead of buttons', 'shared-product-specs' ); ?>
			(+<?php echo wp_kses_post( wc_price( $extra_price ) ); ?>)
		</label>
		<span>
			<?php esc_html_e( 'Total:', 'shared-product-specs' ); ?>
			<strong
				class="shared-specs-total"
				aria-live="polite"
				data-base-price="<?php echo esc_attr( $base_price ); ?>"
				data-extra-price="<?php echo esc_attr( $extra_price ); ?>"
				data-format="<?php echo esc_attr( wp_json_encode( $price_format ) ); ?>"
			><?php echo wp_kses_post( wc_price( $base_price ) ); ?></strong>
		</span>
	</div>
	<?php
}

/**
 * Loads the styles and the script of the product page.
 */
function shared_specs_enqueue_assets(): void {
	if ( ! is_product() ) {
		return;
	}

	wp_enqueue_style( 'shared-specs', plugins_url( 'assets/product.css', __DIR__ ), array(), '0.5.1' );
	wp_enqueue_script( 'shared-specs-tablet', plugins_url( 'assets/tablet-option.js', __DIR__ ), array(), '0.5.1', array( 'in_footer' => true ) );
}

/**
 * Remembers the choice when the product is added to the cart.
 *
 * Only the fact of the choice is taken from the request, never a price.
 *
 * @param array $cart_item_data Extra data of the cart item.
 * @param int   $product_id     Product ID.
 * @return array
 */
function shared_specs_add_tablet_to_cart( array $cart_item_data, int $product_id ): array {
	$product = wc_get_product( $product_id );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The WooCommerce "add to cart" form has no nonce.
	if ( isset( $_POST['shared_specs_tablet'] ) && $product && shared_specs_has_tablet_option( $product ) ) {
		$cart_item_data['shared_specs_tablet'] = true;
	}

	return $cart_item_data;
}

/**
 * Sets the price of cart items with the tablet.
 *
 * WooCommerce may calculate totals several times per request, so the price is
 * always counted from a fresh product and the extra is never added twice.
 *
 * The catalog is not asked again here: a choice that is already in the cart
 * keeps its price even if the catalog file breaks.
 *
 * @param WC_Cart $cart Cart.
 */
function shared_specs_set_cart_prices( WC_Cart $cart ): void {
	foreach ( $cart->get_cart() as $cart_item ) {
		if ( empty( $cart_item['shared_specs_tablet'] ) ) {
			continue;
		}

		$product = wc_get_product( $cart_item['product_id'] );
		$cart_item['data']->set_price( (float) $product->get_price() + shared_specs_get_tablet_price( $product ) );
	}
}

/**
 * Shows the photo with the tablet for cart items with the tablet.
 *
 * Every cart item has its own product object, so the product in the shop and
 * the same grill without the tablet keep their main photo.
 *
 * @param WC_Cart $cart Cart.
 */
function shared_specs_set_cart_images( WC_Cart $cart ): void {
	foreach ( $cart->get_cart() as $cart_item ) {
		if ( empty( $cart_item['shared_specs_tablet'] ) ) {
			continue;
		}

		// The main photo is not in the gallery, so the second photo of the product is the first one here.
		$gallery = wc_get_product( $cart_item['product_id'] )->get_gallery_image_ids();

		if ( $gallery ) {
			$cart_item['data']->set_image_id( $gallery[0] );
		}
	}
}

/**
 * Shows the choice in the cart and at checkout.
 *
 * @param array $item_data Rows to show under the product name.
 * @param array $cart_item Cart item.
 * @return array
 */
function shared_specs_show_tablet_in_cart( array $item_data, array $cart_item ): array {
	if ( ! empty( $cart_item['shared_specs_tablet'] ) ) {
		$item_data[] = array(
			'key'   => __( 'Control panel', 'shared-product-specs' ),
			'value' => __( 'Tablet', 'shared-product-specs' ),
		);
	}

	return $item_data;
}

/**
 * Saves the choice in the order.
 *
 * @param WC_Order_Item_Product $item          Order item.
 * @param string                $cart_item_key Cart item key.
 * @param array                 $cart_item     Cart item.
 */
function shared_specs_save_tablet_in_order( WC_Order_Item_Product $item, string $cart_item_key, array $cart_item ): void {
	if ( ! empty( $cart_item['shared_specs_tablet'] ) ) {
		$item->add_meta_data( __( 'Control panel', 'shared-product-specs' ), __( 'Tablet', 'shared-product-specs' ) );
	}
}
