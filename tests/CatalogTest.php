<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../plugin/shared-product-specs/includes/class-shared-specs-catalog.php';

/**
 * Tests the catalog class without WordPress, on a temporary JSON file.
 */
final class CatalogTest extends TestCase {

	private const VALID_JSON = '{"SKU-1":{"grates":3,"volume_l":60,"power_kw":12.5,"max_temp_c":300}}';

	private string $path;

	protected function setUp(): void {
		$this->path = tempnam( sys_get_temp_dir(), 'catalog' );
		file_put_contents( $this->path, self::VALID_JSON );
	}

	protected function tearDown(): void {
		if ( file_exists( $this->path ) ) {
			unlink( $this->path );
		}
	}

	public function test_returns_specs_by_sku(): void {
		$catalog = new Shared_Specs_Catalog( $this->path );

		$this->assertSame(
			array(
				'grates'     => 3,
				'volume_l'   => 60,
				'power_kw'   => 12.5,
				'max_temp_c' => 300,
			),
			$catalog->get_specs( 'SKU-1' )
		);
	}

	public function test_missing_file(): void {
		unlink( $this->path );

		$this->expectExceptionMessage( 'Catalog file is missing or not readable.' );
		( new Shared_Specs_Catalog( $this->path ) )->get_specs( 'SKU-1' );
	}

	public function test_version_of_missing_file(): void {
		unlink( $this->path );

		$this->expectExceptionMessage( 'Catalog file is missing or not readable.' );
		( new Shared_Specs_Catalog( $this->path ) )->get_version();
	}

	public function test_unknown_sku(): void {
		$this->expectExceptionMessage( 'SKU is not in the catalog.' );
		( new Shared_Specs_Catalog( $this->path ) )->get_specs( 'SKU-2' );
	}

	#[DataProvider( 'bad_content' )]
	public function test_bad_content( string $json, string $message ): void {
		file_put_contents( $this->path, $json );

		$this->expectExceptionMessage( $message );
		( new Shared_Specs_Catalog( $this->path ) )->get_specs( 'SKU-1' );
	}

	public static function bad_content(): array {
		return array(
			'broken JSON'       => array( '{broken', 'Catalog file is not valid JSON.' ),
			'empty file'        => array( '', 'Catalog file is not valid JSON.' ),
			'missing field'     => array( '{"SKU-1":{"grates":3}}', 'Product specs are incomplete or not numeric.' ),
			'text, not number'  => array( '{"SKU-1":{"grates":"3","volume_l":60,"power_kw":12,"max_temp_c":300}}', 'Product specs are incomplete or not numeric.' ),
			'product is a text' => array( '{"SKU-1":"text"}', 'Product specs are incomplete or not numeric.' ),
		);
	}

	public function test_version_depends_on_time_and_size(): void {
		$catalog = new Shared_Specs_Catalog( $this->path );
		touch( $this->path, 1000 );
		clearstatcache();
		$first = $catalog->get_version();

		$this->assertSame( $first, $catalog->get_version() );

		touch( $this->path, 2000 );
		clearstatcache();
		$this->assertNotSame( $first, $catalog->get_version() );

		file_put_contents( $this->path, self::VALID_JSON . "\n" );
		touch( $this->path, 1000 );
		clearstatcache();
		$this->assertNotSame( $first, $catalog->get_version() );
	}
}
