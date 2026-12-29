<?php
/**
 * Fills a shop with demo content: categories, products, pages and the menu.
 * Safe to run again: everything is found by SKU or slug and updated.
 *
 * Run by setup.sh: studio wp eval-file fill-shop.php shop-ua.json
 */

// Functions for media uploads are loaded only in the admin area by default.
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$data = json_decode( file_get_contents( $args[0] ), true );

if ( ! is_array( $data ) ) {
	WP_CLI::error( 'Cannot read shop data: ' . $args[0] );
}

/**
 * Uploads an image from the repository once and returns its ID.
 */
function demo_image_id( string $name ): int {
	$found = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'name'        => $name,
			'fields'      => 'ids',
		)
	);

	if ( $found ) {
		return $found[0];
	}

	// media_handle_sideload() moves the file, so it gets a copy.
	$copy = wp_tempnam( $name );
	copy( dirname( __DIR__ ) . "/images/$name.png", $copy );

	$id = media_handle_sideload(
		array(
			'name'     => "$name.png",
			'tmp_name' => $copy,
		)
	);

	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id );
	}

	return $id;
}

update_option( 'blogdescription', $data['tagline'] );

// Categories. The slug is the same in every shop, the name is translated.
$category_ids = array();

foreach ( $data['categories'] as $position => $category ) {
	$term = get_term_by( 'slug', $category['slug'], 'product_cat' );

	if ( $term ) {
		$term_id = $term->term_id;
		wp_update_term( $term_id, 'product_cat', array( 'name' => $category['name'] ) );
	} else {
		$term = wp_insert_term( $category['name'], 'product_cat', array( 'slug' => $category['slug'] ) );

		if ( is_wp_error( $term ) ) {
			WP_CLI::error( $term );
		}

		$term_id = $term['term_id'];
	}

	update_term_meta( $term_id, 'thumbnail_id', demo_image_id( $category['image'] ) );
	update_term_meta( $term_id, 'order', $position );

	$category_ids[ $category['slug'] ] = $term_id;
}

// Products. An existing product is found by SKU and updated.
foreach ( $data['products'] as $item ) {
	$id      = wc_get_product_id_by_sku( $item['sku'] );
	$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
	$images  = array_map( 'demo_image_id', $item['images'] );

	$product->set_sku( $item['sku'] );
	$product->set_slug( $item['slug'] );
	$product->set_name( $item['name'] );
	$product->set_short_description( $item['description'] );
	$product->set_status( 'publish' );
	$product->set_category_ids( array( $category_ids[ $item['category'] ] ) );
	$product->set_image_id( $images[0] );
	$product->set_gallery_image_ids( array_slice( $images, 1 ) );
	$product->set_regular_price( $item['price'] );
	$product->set_sale_price( $item['sale_price'] ?? '' );
	$product->set_featured( $item['featured'] ?? false );
	$product->set_date_created( $item['added'] );
	$product->update_meta_data( 'shared_specs_tablet_price', $item['tablet_price'] ?? 0 );
	$product->save();
}

// WooCommerce created its pages before the site language was set,
// so their titles are English. Its own translations fix that.
$titles = array(
	'shop'      => _x( 'Shop', 'Page title', 'woocommerce' ),
	'cart'      => _x( 'Cart', 'Page title', 'woocommerce' ),
	'checkout'  => _x( 'Checkout', 'Page title', 'woocommerce' ),
	'myaccount' => _x( 'My account', 'Page title', 'woocommerce' ),
);

foreach ( $titles as $page => $title ) {
	wp_update_post(
		array(
			'ID'         => wc_get_page_id( $page ),
			'post_title' => $title,
		)
	);
}

// Homepage. The "Homepage" template of Storefront prints product sections.
$home    = get_page_by_path( 'home' );
$home_id = wp_insert_post(
	array(
		'ID'          => $home ? $home->ID : 0,
		'post_type'   => 'page',
		'post_name'   => 'home',
		'post_title'  => __( 'Home' ),
		'post_status' => 'publish',
	)
);

update_post_meta( $home_id, '_wp_page_template', 'template-homepage.php' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );

// Main menu: the shop page and the categories. It is rebuilt on every run.
wp_delete_nav_menu( 'main' );
$menu_id = wp_create_nav_menu( 'Main' );

wp_update_nav_menu_item(
	$menu_id,
	0,
	array(
		'menu-item-type'      => 'post_type',
		'menu-item-object'    => 'page',
		'menu-item-object-id' => wc_get_page_id( 'shop' ),
		'menu-item-status'    => 'publish',
	)
);

foreach ( $category_ids as $term_id ) {
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-type'      => 'taxonomy',
			'menu-item-object'    => 'product_cat',
			'menu-item-object-id' => $term_id,
			'menu-item-status'    => 'publish',
		)
	);
}

set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id ) );

WP_CLI::success( count( $data['products'] ) . ' products saved.' );
