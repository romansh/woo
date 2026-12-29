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

	// The shop already has a unit setting: WooCommerce > Settings > Products.
	$use_us_units = 'in' === get_option( 'woocommerce_dimension_unit' );
	$rows         = shared_specs_get_rows( shared_specs_get_for_product( $product ), $use_us_units );

	// No rows: the specs are not available, or an accessory has none at all.
	if ( ! $rows ) {
		return;
	}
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
 * @return array Rows with 'label' and 'value', only for the specs the product has.
 */
function shared_specs_get_rows( array $specs, bool $use_us_units ): array {
	$rows = array();

	if ( isset( $specs['grates'] ) ) {
		$rows['grates'] = array(
			'label' => __( 'Number of grates', 'shared-product-specs' ),
			'value' => shared_specs_format_number( $specs['grates'] ),
		);
	}

	if ( isset( $specs['volume_l'] ) ) {
		if ( $use_us_units ) {
			/* translators: %s: volume in cubic feet. */
			$value = sprintf( __( '%s cu ft', 'shared-product-specs' ), shared_specs_format_number( shared_specs_litres_to_cubic_feet( $specs['volume_l'] ) ) );
		} else {
			/* translators: %s: volume in litres. */
			$value = sprintf( __( '%s L', 'shared-product-specs' ), shared_specs_format_number( $specs['volume_l'] ) );
		}

		$rows['volume'] = array(
			'label' => __( 'Volume', 'shared-product-specs' ),
			'value' => $value,
		);
	}

	if ( isset( $specs['power_kw'] ) ) {
		if ( $use_us_units ) {
			/* translators: %s: power in BTU per hour. */
			$value = sprintf( __( '%s BTU/h', 'shared-product-specs' ), shared_specs_format_number( shared_specs_kilowatts_to_btu( $specs['power_kw'] ) ) );
		} else {
			/* translators: %s: power in kilowatts. */
			$value = sprintf( __( '%s kW', 'shared-product-specs' ), shared_specs_format_number( $specs['power_kw'] ) );
		}

		$rows['power'] = array(
			'label' => __( 'Power', 'shared-product-specs' ),
			'value' => $value,
		);
	}

	if ( isset( $specs['max_temp_c'] ) ) {
		if ( $use_us_units ) {
			/* translators: %s: temperature in degrees Fahrenheit. */
			$value = sprintf( __( '%s °F', 'shared-product-specs' ), shared_specs_format_number( shared_specs_celsius_to_fahrenheit( $specs['max_temp_c'] ) ) );
		} else {
			/* translators: %s: temperature in degrees Celsius. */
			$value = sprintf( __( '%s °C', 'shared-product-specs' ), shared_specs_format_number( $specs['max_temp_c'] ) );
		}

		$rows['max-temp'] = array(
			'label' => __( 'Maximum temperature', 'shared-product-specs' ),
			'value' => $value,
		);
	}

	return $rows;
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
