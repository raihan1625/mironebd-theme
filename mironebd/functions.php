<?php
/**
 * MirOne BD theme functions.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIRONEBD_VERSION', '1.9.38' );
define( 'MIRONEBD_DIR', get_template_directory() );
define( 'MIRONEBD_URI', get_template_directory_uri() );

require_once MIRONEBD_DIR . '/inc/customizer.php';
require_once MIRONEBD_DIR . '/inc/woocommerce.php';
require_once MIRONEBD_DIR . '/inc/template-functions.php';
require_once MIRONEBD_DIR . '/inc/landing.php';
require_once MIRONEBD_DIR . '/inc/quick-order.php';
require_once MIRONEBD_DIR . '/inc/order-guard.php';
require_once MIRONEBD_DIR . '/inc/tracking.php';
require_once MIRONEBD_DIR . '/inc/seo.php';
require_once MIRONEBD_DIR . '/inc/courier-check.php';
require_once MIRONEBD_DIR . '/inc/checkout.php';
require_once MIRONEBD_DIR . '/inc/order-statuses.php';
require_once MIRONEBD_DIR . '/inc/live-search.php';
require_once MIRONEBD_DIR . '/inc/abandoned.php';
require_once MIRONEBD_DIR . '/inc/product-landing.php';
require_once MIRONEBD_DIR . '/inc/top-products.php';
require_once MIRONEBD_DIR . '/inc/spin-wheel.php';
require_once MIRONEBD_DIR . '/inc/auto-reviews.php';
require_once MIRONEBD_DIR . '/inc/real-reviews.php';

/**
 * Theme setup.
 */
function mironebd_setup() {
	load_theme_textdomain( 'custom-theme', MIRONEBD_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 120,
			'width'       => 400,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'customize-selective-refresh-widgets' );

	register_nav_menus(
		array(
			'main-menu' => __( 'Main Menu (header nav bar)', 'custom-theme' ),
			'topbar'    => __( 'Top Bar Menu', 'custom-theme' ),
			'footer-1'  => __( 'Footer - Quick Links', 'custom-theme' ),
			'footer-2'  => __( 'Footer - Customer Service', 'custom-theme' ),
			'mobile'    => __( 'Mobile Menu', 'custom-theme' ),
		)
	);
}
add_action( 'after_setup_theme', 'mironebd_setup' );

/**
 * Enqueue styles and scripts.
 */
function mironebd_assets() {
	wp_enqueue_style( 'mironebd-main', MIRONEBD_URI . '/assets/css/main.css', array(), MIRONEBD_VERSION );
	wp_enqueue_style( 'mironebd-style', get_stylesheet_uri(), array( 'mironebd-main' ), MIRONEBD_VERSION );

	wp_enqueue_script( 'mironebd-main', MIRONEBD_URI . '/assets/js/main.js', array(), MIRONEBD_VERSION, true );
	wp_localize_script(
		'mironebd-main',
		'CT_SEARCH',
		array(
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'ct_live_search' ),
			'viewAll'   => __( 'View all results', 'custom-theme' ),
			'noResults' => __( 'No products found', 'custom-theme' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'mironebd_assets' );

/**
 * Request font-display:swap on enqueued Google Fonts stylesheets —
 * Elementor's Roboto TTF otherwise blocks text during the swap period.
 */
function mironebd_google_fonts_display_swap( $tag ) {
	if ( false === strpos( $tag, 'fonts.googleapis.com' ) || false !== strpos( $tag, 'display=' ) ) {
		return $tag;
	}
	return preg_replace( '/(fonts\.googleapis\.com[^\'"]*)/', '$1&#038;display=swap', $tag );
}
add_filter( 'style_loader_tag', 'mironebd_google_fonts_display_swap' );

/**
 * Widget areas.
 */
function mironebd_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Blog Sidebar', 'custom-theme' ),
			'id'            => 'sidebar-blog',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);
	register_sidebar(
		array(
			'name'          => __( 'Shop Sidebar', 'custom-theme' ),
			'id'            => 'sidebar-shop',
			'description'   => __( 'Filters shown beside products on shop and category pages.', 'custom-theme' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);
}
add_action( 'widgets_init', 'mironebd_widgets_init' );

/**
 * Body classes.
 */
function mironebd_body_classes( $classes ) {
	$classes[] = 'custom-theme';
	if ( ! class_exists( 'WooCommerce' ) ) {
		$classes[] = 'no-woocommerce';
	}
	// Toolbar suppressed on product pages — lets CSS drop the sticky ATC
	// bar to the screen edge and trim the bottom clearance.
	if ( function_exists( 'is_product' ) && is_product() && get_theme_mod( 'mironebd_mt_hide_product', true ) ) {
		$classes[] = 'ct-mt-hidden';
	}
	return $classes;
}
add_filter( 'body_class', 'mironebd_body_classes' );

/**
 * Product category dropdown for the header search form.
 */
function mironebd_category_select() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$selected = isset( $_GET['product_cat'] ) ? sanitize_text_field( wp_unslash( $_GET['product_cat'] ) ) : '';
	wp_dropdown_categories(
		array(
			'taxonomy'         => 'product_cat',
			'name'             => 'product_cat',
			'class'            => 'search-category',
			'show_option_all'  => __( 'Select category', 'custom-theme' ),
			'orderby'          => 'name',
			'hierarchical'     => true,
			'depth'            => 2,
			'show_count'       => false,
			'hide_empty'       => true,
			'selected'         => $selected,
			'value_field'      => 'slug',
			'echo'             => true,
		)
	);
}

/**
 * Header cart fragment (updates count/subtotal via WC AJAX).
 */
function mironebd_cart_fragment( $fragments ) {
	if ( ! function_exists( 'WC' ) ) {
		return $fragments;
	}
	ob_start();
	mironebd_cart_link();
	$fragments['a.mbd-cart'] = ob_get_clean();
	ob_start();
	mironebd_mt_cart_link();
	$fragments['a.mt-cart'] = ob_get_clean();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'mironebd_cart_fragment' );

/**
 * Header cart link markup.
 */
function mironebd_cart_link() {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$total = WC()->cart ? WC()->cart->get_cart_subtotal() : '';
	?>
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="mbd-cart" title="<?php esc_attr_e( 'Cart', 'custom-theme' ); ?>">
		<span class="mbd-cart-icon">
			<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 3h2l2.4 12.2a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 7H6"/></svg>
			<span class="mbd-cart-count"><?php echo esc_html( $count ); ?></span>
		</span>
		<span class="mbd-cart-text">
			<span class="mbd-cart-label"><?php esc_html_e( 'Shopping Cart', 'custom-theme' ); ?></span>
			<span class="mbd-cart-total"><?php echo wp_kses_post( $total ); ?></span>
		</span>
	</a>
	<?php
}

/**
 * Mobile toolbar cart link markup — same element for the fragment target
 * so the count stays fresh on LiteSpeed-cached pages.
 */
function mironebd_mt_cart_link() {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	?>
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="mt-item mt-cart">
		<?php echo mironebd_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<span><?php esc_html_e( 'Cart', 'custom-theme' ); ?></span>
		<em class="mt-cart-count"><?php echo esc_html( $count ); ?></em>
	</a>
	<?php
}

/**
 * Icon helper (inline SVG, no icon font dependency).
 */
function mironebd_icon( $name ) {
	$icons = array(
		'user'    => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg>',
		'search'  => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
		'compare' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3 4 7l5 4"/><path d="M4 7h12a4 4 0 0 1 4 4v1"/><path d="m15 21 5-4-5-4"/><path d="M20 17H8a4 4 0 0 1-4-4v-1"/></svg>',
		'menu'    => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>',
		'phone'   => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.5 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>',
		'pin'     => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
		'mail'    => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>',
		'facebook'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M14 8h3V5h-3c-2.2 0-4 1.8-4 4v2H7v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1Z"/></svg>',
		'instagram' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".9" fill="currentColor" stroke="none"/></svg>',
		'youtube'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 12c0-2.5-.3-4.2-.5-4.7-.3-.8-1-1.3-1.8-1.4C17.4 5.6 14.9 5.5 12 5.5s-5.4.1-7.7.4c-.8.1-1.5.6-1.8 1.4C2.3 7.8 2 9.5 2 12s.3 4.2.5 4.7c.3.8 1 1.3 1.8 1.4 2.3.3 4.8.4 7.7.4s5.4-.1 7.7-.4c.8-.1 1.5-.6 1.8-1.4.2-.5.5-2.2.5-4.7Zm-12-3.5 5 3.5-5 3.5V8.5Z"/></svg>',
		'tiktok'    => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M16.6 3c.4 2.2 1.9 3.6 4.4 3.8v3.1c-1.5 0-3-.5-4.4-1.4v6.3c0 3.9-2.9 6.2-6.2 6.2A5.9 5.9 0 0 1 4.5 15c0-3.4 2.8-6 6.5-5.9v3.3c-1.8-.1-3.3 1-3.3 2.7 0 1.5 1.2 2.6 2.6 2.6 1.6 0 2.9-1.2 2.9-3.1V3h3.4Z"/></svg>',
		'cart'    => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 3h2l2.4 12.2a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 7H6"/></svg>',
		'home'    => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2h-4v-6h-6v6H5a2 2 0 0 1-2-2v-9Z"/></svg>',
		'shop'    => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16l-1.2 12a2 2 0 0 1-2 1.8H7.2a2 2 0 0 1-2-1.8L4 7Z"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/></svg>',
		'grid'    => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
		'chevron' => '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m6 9 6 6 6-6"/></svg>',
		'arrow'   => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>',
		'check'   => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m4 12.5 5 5L20 6.5"/></svg>',
		'truck'   => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/></svg>',
		'shield'  => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 2 4 6v6c0 5 3.4 8.4 8 10 4.6-1.6 8-5 8-10V6l-8-4Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>',
		'support' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.6 2.3c-.8.4-1.1 1-1.1 1.7v.5"/><circle cx="12" cy="17" r=".5" fill="currentColor"/></svg>',
		'wallet'  => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20 7H5a2 2 0 0 1 0-4h13v4"/><path d="M20 7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"/><circle cx="16.5" cy="14" r="1.2" fill="currentColor" stroke="none"/></svg>',
		'close'   => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}
