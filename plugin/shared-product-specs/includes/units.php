<?php
/**
 * Converts metric catalog values to US units.
 *
 * @package Shared_Product_Specs
 */

/**
 * Converts litres to cubic feet.
 *
 * @param float $litres Volume in litres.
 * @return float
 */
function shared_specs_litres_to_cubic_feet( float $litres ): float {
	return round( $litres * 0.0353147, 1 );
}

/**
 * Converts kilowatts to BTU per hour, rounded to hundreds.
 *
 * @param float $kilowatts Power in kilowatts.
 * @return float
 */
function shared_specs_kilowatts_to_btu( float $kilowatts ): float {
	return round( $kilowatts * 3412.142, -2 );
}

/**
 * Converts degrees Celsius to degrees Fahrenheit.
 *
 * @param float $celsius Temperature in Celsius.
 * @return float
 */
function shared_specs_celsius_to_fahrenheit( float $celsius ): float {
	return round( $celsius * 9 / 5 + 32 );
}
