<?php
/**
 * Keeps a local copy of a catalog that is published on the web.
 *
 * Shops on different servers cannot read the same file, but they can download it
 * from the same address. The rest of the plugin always reads a local file.
 *
 * @package Shared_Product_Specs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the path of the catalog file to read.
 *
 * Two constants in wp-config.php are supported. SHARED_SPECS_CATALOG_URL wins,
 * without it the file from SHARED_SPECS_CATALOG_PATH is used.
 *
 * @return string
 */
function shared_specs_get_catalog_path(): string {
	if ( ! defined( 'SHARED_SPECS_CATALOG_URL' ) ) {
		return defined( 'SHARED_SPECS_CATALOG_PATH' ) ? SHARED_SPECS_CATALOG_PATH : '';
	}

	$name = 'shared-specs-' . md5( SHARED_SPECS_CATALOG_URL );
	$path = wp_upload_dir()['basedir'] . '/' . $name . '.json';

	if ( ! get_transient( $name ) ) {
		// Set before the download: if the server is down, the next try is in five minutes, not on the next page view.
		set_transient( $name, 1, 5 * MINUTE_IN_SECONDS );

		try {
			shared_specs_download_catalog( SHARED_SPECS_CATALOG_URL, $path );
		} catch ( RuntimeException $e ) {
			// The previous copy stays in place, so the shop keeps showing the last good data.
			wc_get_logger()->error(
				sprintf( '%s URL: "%s".', $e->getMessage(), SHARED_SPECS_CATALOG_URL ),
				array( 'source' => 'shared-product-specs' )
			);
		}
	}

	return $path;
}

/**
 * Downloads the catalog and replaces the local copy.
 *
 * @param string $url  Address of the JSON file.
 * @param string $path Where to save it.
 * @throws RuntimeException If the download failed or the answer is not JSON.
 */
function shared_specs_download_catalog( string $url, string $path ): void {
	$response = wp_remote_get( $url, array( 'timeout' => 5 ) );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		throw new RuntimeException( 'Catalog could not be downloaded.' );
	}

	$json = wp_remote_retrieve_body( $response );

	if ( ! is_array( json_decode( $json, true ) ) ) {
		throw new RuntimeException( 'Downloaded catalog is not valid JSON.' );
	}

	// Write to a temporary file, then rename: nobody can read a half-written catalog.
	$temp = $path . '.' . wp_generate_password( 8, false );

	// phpcs:ignore WordPress.WP.AlternativeFunctions -- Local files, WP_Filesystem may ask for FTP access.
	if ( false === file_put_contents( $temp, $json ) || ! rename( $temp, $path ) ) {
		throw new RuntimeException( 'Downloaded catalog could not be saved.' );
	}
}
