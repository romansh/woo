<?php
/**
 * Gets product specs for the site: WordPress cache and error log.
 *
 * @package Shared_Product_Specs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns specs from the cache, or reads the catalog if the file has changed.
 *
 * Errors are not cached: the exception goes to the caller.
 *
 * @param Shared_Specs_Catalog $catalog Catalog to read from.
 * @param string               $sku     Product SKU.
 * @return array Numbers in metric units and the 'tablet' flag, keyed by field name.
 */
function shared_specs_get_cached( Shared_Specs_Catalog $catalog, string $sku ): array {
	$key     = 'shared_specs_' . md5( $sku );
	$version = $catalog->get_version();
	$cached  = get_transient( $key );

	if ( is_array( $cached ) && $cached['version'] === $version ) {
		return $cached['specs'];
	}

	$specs = $catalog->get_specs( $sku );

	set_transient(
		$key,
		array(
			'version' => $version,
			'specs'   => $specs,
		),
		DAY_IN_SECONDS
	);

	return $specs;
}

/**
 * Returns the specs of a product of this shop.
 *
 * If the specs are not available, writes the reason to the log and returns
 * an empty array, so the page works as usual.
 *
 * @param WC_Product $product Product.
 * @return array Numbers in metric units and the 'tablet' flag, keyed by field name. May be empty.
 */
function shared_specs_get_for_product( WC_Product $product ): array {
	$sku  = $product->get_sku();
	$path = defined( 'SHARED_SPECS_CATALOG_PATH' ) ? SHARED_SPECS_CATALOG_PATH : '';

	try {
		return shared_specs_get_cached( new Shared_Specs_Catalog( $path ), $sku );
	} catch ( RuntimeException $e ) {
		// See WooCommerce > Status > Logs, source "shared-product-specs".
		wc_get_logger()->error(
			sprintf( '%s SKU: "%s", file: "%s".', $e->getMessage(), $sku, $path ),
			array( 'source' => 'shared-product-specs' )
		);
		return array();
	}
}
