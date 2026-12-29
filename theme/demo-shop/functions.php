<?php
/**
 * Demo Shop: a child theme of Storefront.
 *
 * WordPress loads this file before functions.php of Storefront.
 * Storefront itself loads style.css of a child theme.
 *
 * @package Demo_Shop
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads translations from the theme's own languages directory.
 */
function demo_shop_load_textdomain(): void {
	load_child_theme_textdomain( 'demo-shop', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'demo_shop_load_textdomain' );

/**
 * Replaces the default colors of Storefront.
 *
 * Storefront builds CSS for links, buttons, the header and the footer from these values.
 *
 * @param array $colors Default values of Storefront settings.
 * @return array
 */
function demo_shop_colors( array $colors ): array {
	return array_merge(
		$colors,
		array(
			'background_color'                       => 'f7f4ee',
			'storefront_heading_color'               => '#23272b',
			'storefront_text_color'                  => '#4a5259',
			'storefront_accent_color'                => '#c8472b',
			'storefront_header_background_color'     => '#ffffff',
			'storefront_header_text_color'           => '#6b747c',
			'storefront_header_link_color'           => '#23272b',
			'storefront_footer_background_color'     => '#23272b',
			'storefront_footer_heading_color'        => '#ffffff',
			'storefront_footer_text_color'           => '#c9cdd1',
			'storefront_footer_link_color'           => '#ffffff',
			'storefront_button_background_color'     => '#c8472b',
			'storefront_button_text_color'           => '#ffffff',
			'storefront_button_alt_background_color' => '#23272b',
			'storefront_button_alt_text_color'       => '#ffffff',
		)
	);
}
add_filter( 'storefront_setting_default_values', 'demo_shop_colors' );

/**
 * Arranges the homepage: banner, categories, new arrivals, offers, recommended.
 *
 * Storefront adds its sections after this file is loaded,
 * so they can be removed or moved only later, on "init".
 */
function demo_shop_arrange_homepage(): void {
	remove_action( 'homepage', 'storefront_homepage_content', 10 );
	remove_action( 'homepage', 'storefront_popular_products', 50 );
	remove_action( 'homepage', 'storefront_best_selling_products', 70 );
	remove_action( 'homepage', 'storefront_woocommerce_brands_homepage_section', 80 );

	// Offers move from the end to the place right after new arrivals.
	remove_action( 'homepage', 'storefront_on_sale_products', 60 );
	add_action( 'homepage', 'storefront_on_sale_products', 35 );
}
add_action( 'init', 'demo_shop_arrange_homepage' );

/**
 * Prints the banner at the top of the homepage.
 */
function demo_shop_hero(): void {
	?>
	<section class="demo-shop-hero">
		<div>
			<h1><?php esc_html_e( 'Grills for long summer evenings', 'demo-shop' ); ?></h1>
			<p><?php esc_html_e( 'A small fictional shop: grills, spare parts and accessories.', 'demo-shop' ); ?></p>
			<a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<?php esc_html_e( 'View the catalog', 'demo-shop' ); ?>
			</a>
		</div>
		<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/hero-grill.svg' ); ?>" alt="" width="820" height="740">
	</section>
	<?php
}
add_action( 'homepage', 'demo_shop_hero', 5 );

/**
 * Sets our own titles for the homepage sections of Storefront.
 *
 * One function serves four filters, current_filter() tells which one is running.
 *
 * @param array $args Settings of the section.
 * @return array
 */
function demo_shop_section_title( array $args ): array {
	$titles = array(
		'storefront_product_categories_args' => __( 'Shop by category', 'demo-shop' ),
		'storefront_recent_products_args'    => __( 'New arrivals', 'demo-shop' ),
		'storefront_on_sale_products_args'   => __( 'Special offers', 'demo-shop' ),
		'storefront_featured_products_args'  => __( 'We recommend', 'demo-shop' ),
	);

	$args['title'] = $titles[ current_filter() ];

	return $args;
}
add_filter( 'storefront_product_categories_args', 'demo_shop_section_title' );
add_filter( 'storefront_recent_products_args', 'demo_shop_section_title' );
add_filter( 'storefront_on_sale_products_args', 'demo_shop_section_title' );
add_filter( 'storefront_featured_products_args', 'demo_shop_section_title' );

/**
 * Prints the "−" button before the quantity field.
 *
 * Browsers show their own arrows only on hover, so the theme has visible buttons.
 */
function demo_shop_minus_button(): void {
	?>
	<button type="button" class="demo-shop-quantity-button" value="minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'demo-shop' ); ?>">−</button>
	<?php
}
add_action( 'woocommerce_before_quantity_input_field', 'demo_shop_minus_button' );

/**
 * Prints the "+" button after the quantity field.
 */
function demo_shop_plus_button(): void {
	?>
	<button type="button" class="demo-shop-quantity-button" value="plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'demo-shop' ); ?>">+</button>
	<?php
}
add_action( 'woocommerce_after_quantity_input_field', 'demo_shop_plus_button' );

/**
 * Loads the script for the quantity buttons on the product page.
 */
function demo_shop_enqueue_scripts(): void {
	if ( is_product() ) {
		wp_enqueue_script( 'demo-shop-quantity', get_stylesheet_directory_uri() . '/assets/quantity.js', array(), '0.1.2', array( 'in_footer' => true ) );
	}
}
add_action( 'wp_enqueue_scripts', 'demo_shop_enqueue_scripts' );

/**
 * Replaces the copyright line in the footer.
 */
function demo_shop_footer_text(): string {
	return __( 'A demo shop. All products are fictional.', 'demo-shop' );
}
add_filter( 'storefront_copyright_text', 'demo_shop_footer_text' );

// Hides the "Built with WooCommerce" link in the footer.
add_filter( 'storefront_credit_link', '__return_false' );
