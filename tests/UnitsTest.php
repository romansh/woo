<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../plugin/shared-product-specs/includes/units.php';

/**
 * Tests conversion from metric to US units.
 */
final class UnitsTest extends TestCase {

	public function test_litres_to_cubic_feet(): void {
		$this->assertSame( 2.1, shared_specs_litres_to_cubic_feet( 60 ) );
	}

	public function test_kilowatts_to_btu_is_rounded_to_hundreds(): void {
		$this->assertSame( 40900.0, shared_specs_kilowatts_to_btu( 12 ) );
	}

	public function test_celsius_to_fahrenheit(): void {
		$this->assertSame( 32.0, shared_specs_celsius_to_fahrenheit( 0 ) );
		$this->assertSame( 572.0, shared_specs_celsius_to_fahrenheit( 300 ) );
	}
}
