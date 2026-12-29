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

	public function test_product_may_have_only_some_specs(): void {
		file_put_contents( $this->path, '{"SKU-1":{"max_temp_c":400,"colour":"red"}}' );

		$this->assertSame( array( 'max_temp_c' => 400 ), ( new Shared_Specs_Catalog( $this->path ) )->get_specs( 'SKU-1' ) );
	}

	public function test_product_may_have_no_specs(): void {
		file_put_contents( $this->path, '{"SKU-1":{}}' );

		$this->assertSame( array(), ( new Shared_Specs_Catalog( $this->path ) )->get_specs( 'SKU-1' ) );
	}

	public function test_returns_tablet_flag(): void {
		file_put_contents( $this->path, '{"SKU-1":{"grates":3,"tablet":true},"SKU-2":{"tablet":false}}' );
		$catalog = new Shared_Specs_Catalog( $this->path );

		$this->assertSame(
			array(
				'grates' => 3,
				'tablet' => true,
			),
			$catalog->get_specs( 'SKU-1' )
		);
		$this->assertSame( array( 'tablet' => false ), $catalog->get_specs( 'SKU-2' ) );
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
			'text, not number'  => array( '{"SKU-1":{"grates":"3"}}', 'Spec "grates" is not a number.' ),
			'null, not number'  => array( '{"SKU-1":{"power_kw":null}}', 'Spec "power_kw" is not a number.' ),
			'tablet is a text'  => array( '{"SKU-1":{"tablet":"yes"}}', 'Spec "tablet" is not true or false.' ),
			'tablet is 1'       => array( '{"SKU-1":{"tablet":1}}', 'Spec "tablet" is not true or false.' ),
			'product is a text' => array( '{"SKU-1":"text"}', 'Product entry is not an object.' ),
			'product is null'   => array( '{"SKU-1":null}', 'SKU is not in the catalog.' ),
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
