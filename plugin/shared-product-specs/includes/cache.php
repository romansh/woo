<?php
/**
 * Keeps product specs in the WordPress cache.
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
 * @return array Numbers keyed by field name, in metric units.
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
