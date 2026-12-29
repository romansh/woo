<?php
/**
 * Reads product specs from the shared JSON catalog.
 *
 * This class does not print anything and does not call WordPress functions,
 * so it can be tested without a running site.
 *
 * @package Shared_Product_Specs
 */

/**
 * Shared JSON catalog.
 */
class Shared_Specs_Catalog {

	/**
	 * Fields every product must have in the catalog.
	 */
	private const FIELDS = array( 'grates', 'volume_l', 'power_kw', 'max_temp_c' );

	/**
	 * Absolute path to the JSON file.
	 *
	 * @var string
	 */
	private string $path;

	/**
	 * Remembers where the catalog is. The file is not read yet.
	 *
	 * @param string $path Absolute path to the JSON file.
	 */
	public function __construct( string $path ) {
		$this->path = $path;
	}

	/**
	 * Returns a string that changes when the file changes.
	 *
	 * @return string
	 * @throws RuntimeException If the file is missing.
	 */
	public function get_version(): string {
		$this->check_file();

		return $this->path . '|' . filemtime( $this->path ) . '|' . filesize( $this->path );
	}

	/**
	 * Returns the specs of one product.
	 *
	 * @param string $sku Product SKU.
	 * @return array Numbers keyed by field name, in metric units.
	 * @throws RuntimeException If the catalog or the product data cannot be used.
	 */
	public function get_specs( string $sku ): array {
		$products = $this->read_file();

		if ( ! isset( $products[ $sku ] ) ) {
			throw new RuntimeException( 'SKU is not in the catalog.' );
		}

		$specs = array();

		foreach ( self::FIELDS as $field ) {
			$value = $products[ $sku ][ $field ] ?? null;

			if ( ! is_int( $value ) && ! is_float( $value ) ) {
				throw new RuntimeException( 'Product specs are incomplete or not numeric.' );
			}

			$specs[ $field ] = $value;
		}

		return $specs;
	}

	/**
	 * Makes sure the file can be read.
	 *
	 * @throws RuntimeException If the file is missing or not readable.
	 */
	private function check_file(): void {
		if ( ! is_file( $this->path ) || ! is_readable( $this->path ) ) {
			throw new RuntimeException( 'Catalog file is missing or not readable.' );
		}
	}

	/**
	 * Reads and decodes the whole file.
	 *
	 * @return array Products keyed by SKU.
	 * @throws RuntimeException If the file is missing or is not valid JSON.
	 */
	private function read_file(): array {
		$this->check_file();

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file, not a URL.
		$products = json_decode( file_get_contents( $this->path ), true );

		if ( ! is_array( $products ) ) {
			throw new RuntimeException( 'Catalog file is not valid JSON.' );
		}

		return $products;
	}
}
