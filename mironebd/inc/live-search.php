<?php
/**
 * Live search — AJAX product suggestions under the header search box.
 * Lightweight custom implementation (no plugin).
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX handler: return matching products as JSON.
 */
function custom_theme_live_search() {
	// No nonce check — search results are public data, and a stale nonce on
	// LiteSpeed-cached pages would silently break suggestions.

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_success( array() );
	}

	$q = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : '';
	if ( strlen( $q ) < 2 ) {
		wp_send_json_success( array() );
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			's'              => $q,
			'fields'         => 'ids',
		)
	);

	$out = array();
	foreach ( $query->posts as $pid ) {
		$p = wc_get_product( $pid );
		if ( ! $p ) {
			continue;
		}
		$img = wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' );
		$out[] = array(
			'title' => html_entity_decode( $p->get_name() ),
			'url'   => $p->get_permalink(),
			'img'   => $img ? $img : wc_placeholder_img_src( 'thumbnail' ),
			'price' => wp_strip_all_tags( $p->get_price_html() ),
		);
	}
	wp_reset_postdata();
	wp_send_json_success( $out );
}

add_action( 'wp_ajax_ct_live_search', 'custom_theme_live_search' );
add_action( 'wp_ajax_nopriv_ct_live_search', 'custom_theme_live_search' );
