/**
 * Makes the "−" and "+" buttons next to the quantity field work.
 *
 * @package Demo_Shop
 */

/**
 * Changes the quantity by one step.
 *
 * @param {Event} event Click anywhere on the page.
 */
function changeQuantity( event ) {
	const button = event.target.closest( '.demo-shop-quantity-button' );

	if ( ! button ) {
		return;
	}

	const input = button.closest( '.quantity' ).querySelector( 'input' );

	// The browser itself respects the min, max and step of the field.
	if ( button.value === 'minus' ) {
		input.stepDown();
	} else {
		input.stepUp();
	}

	// A change made by a script fires no event, but the "Total" line waits for one.
	input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

document.addEventListener( 'click', changeQuantity );
