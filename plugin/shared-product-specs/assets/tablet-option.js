/**
 * Updates the total and the photo on the product page. The real price is set by the server.
 *
 * @package Shared_Product_Specs
 */

( function () {
	const total = document.querySelector( '.shared-specs-total' );

	if ( ! total ) {
		return;
	}

	const form     = total.closest( 'form' );
	const checkbox = form.querySelector( '[name="shared_specs_tablet"]' );
	const quantity = form.querySelector( '[name="quantity"]' );
	const format   = JSON.parse( total.dataset.format );

	// 60990 becomes "60 990,00 ₴" or "$60,990.00", depending on the shop.
	function formatPrice( price ) {
		const parts = price.toFixed( format.decimals ).split( '.' );
		parts[ 0 ]  = parts[ 0 ].replace( /\B(?=(\d{3})+$)/g, format.thousands );

		return format.template.replace( '{amount}', () => parts.join( format.decimal ) );
	}

	function updateTotal() {
		const extra = checkbox.checked ? Number( total.dataset.extraPrice ) : 0;
		const price = Number( total.dataset.basePrice ) + extra;

		total.textContent = formatPrice( price * Number( quantity.value ) );
	}

	// Photo 1 shows the buttons, photo 2 shows the tablet.
	function updatePhoto() {
		const thumbnails = document.querySelectorAll( '.woocommerce-product-gallery .flex-control-thumbs img' );
		const thumbnail  = thumbnails[ checkbox.checked ? 1 : 0 ];

		if ( thumbnail ) {
			thumbnail.click();
		}
	}

	checkbox.addEventListener( 'change', updatePhoto );
	form.addEventListener( 'input', updateTotal );
	form.addEventListener( 'change', updateTotal );

	// The browser may restore a checked box after a page reload.
	updateTotal();
	window.addEventListener( 'load', updatePhoto );
} )();
