<?php
/**
 * Prints the specs block on the product page.
 *
 * @package Shared_Product_Specs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints the specs table for the current product.
 *
 * If the specs are not available, prints nothing and the page works as usual.
 */
function shared_specs_render(): void {
	$product = wc_get_product( get_the_ID() );

	if ( ! $product ) {
		return;
	}

	$sku  = $product->get_sku();
	$path = defined( 'SHARED_SPECS_CATALOG_PATH' ) ? SHARED_SPECS_CATALOG_PATH : '';

	try {
		$specs = shared_specs_get_cached( new Shared_Specs_Catalog( $path ), $sku );
	} catch ( RuntimeException $e ) {
		// See WooCommerce > Status > Logs, source "shared-product-specs".
		wc_get_logger()->error(
			sprintf( '%s SKU: "%s", file: "%s".', $e->getMessage(), $sku, $path ),
			array( 'source' => 'shared-product-specs' )
		);
		return;
	}

	// The shop already has a unit setting: WooCommerce > Settings > Products.
	$use_us_units = 'in' === get_option( 'woocommerce_dimension_unit' );
	$rows         = shared_specs_get_rows( $specs, $use_us_units );
	?>
	<table class="shared-specs shop_attributes">
		<?php foreach ( $rows as $name => $row ) : ?>
			<tr class="shared-specs-<?php echo esc_attr( $name ); ?>">
				<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
				<td><?php echo esc_html( $row['value'] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
	<?php
}

/**
 * Turns raw numbers into labels and values for the table.
 *
 * @param array $specs        Specs from the catalog, in metric units.
 * @param bool  $use_us_units Whether to convert values to US units.
 * @return array Rows with 'label' and 'value'.
 */
function shared_specs_get_rows( array $specs, bool $use_us_units ): array {
	if ( $use_us_units ) {
		/* translators: %s: volume in cubic feet. */
		$volume = sprintf( __( '%s cu ft', 'shared-product-specs' ), shared_specs_format_number( shared_specs_litres_to_cubic_feet( $specs['volume_l'] ) ) );
		/* translators: %s: power in BTU per hour. */
		$power = sprintf( __( '%s BTU/h', 'shared-product-specs' ), shared_specs_format_number( shared_specs_kilowatts_to_btu( $specs['power_kw'] ) ) );
		/* translators: %s: temperature in degrees Fahrenheit. */
		$max_temp = sprintf( __( '%s °F', 'shared-product-specs' ), shared_specs_format_number( shared_specs_celsius_to_fahrenheit( $specs['max_temp_c'] ) ) );
	} else {
		/* translators: %s: volume in litres. */
		$volume = sprintf( __( '%s L', 'shared-product-specs' ), shared_specs_format_number( $specs['volume_l'] ) );
		/* translators: %s: power in kilowatts. */
		$power = sprintf( __( '%s kW', 'shared-product-specs' ), shared_specs_format_number( $specs['power_kw'] ) );
		/* translators: %s: temperature in degrees Celsius. */
		$max_temp = sprintf( __( '%s °C', 'shared-product-specs' ), shared_specs_format_number( $specs['max_temp_c'] ) );
	}

	return array(
		'grates'   => array(
			'label' => __( 'Number of grates', 'shared-product-specs' ),
			'value' => shared_specs_format_number( $specs['grates'] ),
		),
		'volume'   => array(
			'label' => __( 'Volume', 'shared-product-specs' ),
			'value' => $volume,
		),
		'power'    => array(
			'label' => __( 'Power', 'shared-product-specs' ),
			'value' => $power,
		),
		'max-temp' => array(
			'label' => __( 'Maximum temperature', 'shared-product-specs' ),
			'value' => $max_temp,
		),
	);
}

/**
 * Formats a number for the site language: 2.1 in English, 2,1 in Ukrainian.
 *
 * @param float $number Number to format.
 * @return string
 */
function shared_specs_format_number( float $number ): string {
	$decimals = floor( $number ) === $number ? 0 : 1;

	return number_format_i18n( $number, $decimals );
}
