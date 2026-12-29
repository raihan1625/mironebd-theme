<?php
/**
 * SEO & Search module — the pieces organic ranking actually needs:
 * Search Console verification, meta descriptions, Open Graph/Twitter
 * cards, and Organization/WebSite JSON-LD (sitelinks searchbox).
 *
 * Product + Breadcrumb schema are intentionally NOT emitted — WooCommerce
 * already outputs both as JSON-LD and duplicates would confuse parsers.
 * XML sitemap needs nothing: WP core wp-sitemap.xml covers products.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Best available meta description for the current view — a merchant-set
 * front-page description wins, then product/post excerpt or content, term
 * description on taxonomies, tagline fallback. Hard-capped at 155 chars,
 * Bangla-aware.
 *
 * @return string
 */
function custom_theme_seo_description() {
	$desc = '';
	if ( is_front_page() ) {
		$desc = trim( (string) get_theme_mod( 'mironebd_seo_home_desc', '' ) );
	}
	if ( '' === $desc && is_singular() ) {
		$post = get_post();
		$desc = $post && '' !== $post->post_excerpt
			? $post->post_excerpt
			: wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$desc = wp_strip_all_tags( (string) term_description() );
	}
	if ( '' === trim( $desc ) ) {
		$desc = get_bloginfo( 'description' );
	}
	$desc = trim( preg_replace( '/\s+/u', ' ', $desc ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $desc, 0, 155 ) : substr( $desc, 0, 155 );
}

/**
 * Meta description tag in <head>.
 */
function custom_theme_seo_meta() {
	if ( ! get_theme_mod( 'mironebd_seo_desc', true ) ) {
		return;
	}
	$desc = custom_theme_seo_description();
	if ( '' !== $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'custom_theme_seo_meta', 1 );

/**
 * Google Search Console verification — merchant pastes either the token
 * or the whole <meta> tag from Search Console; we extract the token.
 */
function custom_theme_seo_gsc() {
	$raw = trim( (string) get_theme_mod( 'mironebd_seo_gsc', '' ) );
	if ( '' === $raw ) {
		return;
	}
	if ( preg_match( '/content=["\']([^"\']+)["\']/', $raw, $m ) ) {
		$raw = $m[1];
	}
	$raw = preg_replace( '/[^A-Za-z0-9_-]/', '', $raw );
	if ( '' !== $raw ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $raw ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'custom_theme_seo_gsc', 1 );

/**
 * Canonical-ish URL for OG — permalink on singular views, current URL
 * elsewhere (query args stripped of tracking params).
 *
 * @return string
 */
function custom_theme_seo_url() {
	if ( is_singular() ) {
		return (string) get_permalink();
	}
	return home_url( add_query_arg( array(), '' ) );
}

/**
 * OG/Twitter image — post thumbnail, else custom logo, else site icon.
 *
 * @return string
 */
function custom_theme_seo_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$img = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $img ) {
			return $img[0];
		}
	}
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$img = wp_get_attachment_image_src( $logo_id, 'full' );
		if ( $img ) {
			return $img[0];
		}
	}
	$icon = get_site_icon_url();
	return $icon ? $icon : '';
}

/**
 * Open Graph + Twitter card tags — better shares on Facebook/Messenger,
 * which is where most BD ad traffic gets re-shared organically.
 */
function custom_theme_seo_og() {
	if ( ! get_theme_mod( 'mironebd_seo_og', true ) ) {
		return;
	}
	$title = is_singular() ? get_the_title() : wp_get_document_title();
	$desc  = custom_theme_seo_description();
	$type  = 'website';
	if ( function_exists( 'is_product' ) && is_product() ) {
		$type = 'product';
	} elseif ( is_single() ) {
		$type = 'article';
	}
	$tags = array(
		'og:title'            => $title,
		'og:description'      => $desc,
		'og:url'              => custom_theme_seo_url(),
		'og:type'             => $type,
		'og:site_name'        => get_bloginfo( 'name' ),
		'twitter:card'        => 'summary_large_image',
		'twitter:title'       => $title,
		'twitter:description' => $desc,
	);
	$img = custom_theme_seo_image();
	if ( '' !== $img ) {
		$tags['og:image']      = $img;
		$tags['twitter:image'] = $img;
	}
	if ( 'product' === $type ) {
		$product = wc_get_product( get_the_ID() );
		if ( $product ) {
			$tags['product:price:amount']   = (string) $product->get_price();
			$tags['product:price:currency'] = get_woocommerce_currency();
		}
	}
	foreach ( $tags as $prop => $val ) {
		if ( '' !== (string) $val ) {
			$attr = 0 === strpos( $prop, 'twitter:' ) || 'twitter:card' === $prop ? 'name' : 'property';
			echo '<meta ' . esc_attr( $attr ) . '="' . esc_attr( $prop ) . '" content="' . esc_attr( $val ) . '">' . "\n";
		}
	}
}
add_action( 'wp_head', 'custom_theme_seo_og', 5 );

/**
 * JSON-LD structured data — Organization + WebSite (+sitelinks searchbox)
 * on the front page, BreadcrumbList on product pages. Product schema is
 * left to WooCommerce's own markup.
 */
function custom_theme_seo_schema() {
	if ( ! get_theme_mod( 'mironebd_seo_schema', true ) ) {
		return;
	}
	$graphs = array();
	if ( is_front_page() ) {
		$same_as = array_filter(
			array(
				get_theme_mod( 'mironebd_facebook', '' ),
				get_theme_mod( 'mironebd_instagram', '' ),
				get_theme_mod( 'mironebd_tiktok', '' ),
				get_theme_mod( 'mironebd_youtube', '' ),
			)
		);
		$org = array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		);
		$logo_id = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$img = wp_get_attachment_image_src( $logo_id, 'full' );
			if ( $img ) {
				$org['logo'] = $img[0];
			}
		}
		if ( $same_as ) {
			$org['sameAs'] = array_values( $same_as );
		}
		$graphs[] = $org;
		$graphs[] = array(
			'@type'           => 'WebSite',
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}
	// No BreadcrumbList here — WooCommerce already emits one on product
	// pages; a duplicate would be redundant.
	if ( $graphs ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graphs ) ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'custom_theme_seo_schema', 6 );

/**
 * Front-page title override — merchant copy wins over the default
 * "Site Title – Tagline" document title, so the homepage SERP title can
 * carry real keywords (e.g. "MirOne – Men's Bags & Accessories in
 * Bangladesh") instead of a bare tagline.
 *
 * @param array $parts document_title_parts.
 * @return array
 */
function custom_theme_seo_title( $parts ) {
	$t = trim( (string) get_theme_mod( 'mironebd_seo_home_title', '' ) );
	if ( is_front_page() && '' !== $t ) {
		$parts['title'] = $t;
		unset( $parts['tagline'], $parts['site'] );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'custom_theme_seo_title' );
