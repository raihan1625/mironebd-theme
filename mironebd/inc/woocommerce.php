<?php
/**
 * WooCommerce integration: theme support, wrappers, product card, buy-now.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Declare WooCommerce support + product gallery features.
 */
function mironebd_woocommerce_setup() {
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'mironebd_woocommerce_setup' );

// Shop layout: 4 columns desktop, grid handled in CSS.
add_filter(
	'loop_shop_columns',
	function () {
		return 4;
	}
);

add_filter(
	'loop_shop_per_page',
	function () {
		return 16;
	}
);

/**
 * Whether the current page is a product listing (shop/category/tag/attribute).
 */
function mironebd_is_catalog() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
}

/**
 * Whether the shop sidebar should render.
 */
function mironebd_has_shop_sidebar() {
	return mironebd_is_catalog()
		&& is_active_sidebar( 'sidebar-shop' )
		&& get_theme_mod( 'mironebd_shop_sidebar', true );
}

/**
 * Prevent double sub-category rendering. The theme renders its own styled
 * sub-category cards (inc/landing.php) — force WC's native subcategory
 * display off so nothing appears twice.
 */
function custom_theme_suppress_native_subcats( $value ) {
	if ( get_theme_mod( 'mironebd_subcat_cards', true ) ) {
		return 'products';
	}
	return $value;
}
add_filter( 'pre_option_woocommerce_category_archive_display', 'custom_theme_suppress_native_subcats' );

/**
 * Sale badge — show percentage like WoodMart. Variable products fall
 * back to min variation prices so every card shows "-N%" uniformly
 * instead of mixing percent badges with WC's plain "Sale!" text.
 */
function mironebd_sale_badge( $html, $post, $product ) {
	if ( ! $product->is_on_sale() ) {
		return $html;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( ( ! $regular || ! $sale ) && $product->is_type( 'variable' ) ) {
		$regular = (float) $product->get_variation_regular_price( 'min', true );
		$sale    = (float) $product->get_variation_sale_price( 'min', true );
	}
	if ( $regular > 0 && $sale > 0 && $regular > $sale ) {
		$percent = round( ( ( $regular - $sale ) / $regular ) * 100 );
		return '<span class="onsale">-' . esc_html( $percent ) . '%</span>';
	}
	return $html;
}
add_filter( 'woocommerce_sale_flash', 'mironebd_sale_badge', 10, 3 );

/**
 * Shop toolbar wrapper.
 */
function mironebd_shop_toolbar_before() {
	echo '<div class="shop-toolbar">';
}
add_action( 'woocommerce_before_shop_loop', 'mironebd_shop_toolbar_before', 5 );

function mironebd_shop_toolbar_after() {
	echo '</div>';
}
add_action( 'woocommerce_before_shop_loop', 'mironebd_shop_toolbar_after', 40 );

/**
 * Content wrappers. On catalog pages with an active shop sidebar the layout is
 * a two-column grid: products left, sidebar right.
 */
function mironebd_output_content_wrapper() {
	echo '<div class="container wc-container">';
}
function mironebd_output_content_wrapper_end() {
	echo '</div>';
}
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
add_action( 'woocommerce_before_main_content', 'mironebd_output_content_wrapper', 10 );
add_action( 'woocommerce_after_main_content', 'mironebd_output_content_wrapper_end', 10 );

/* Default WooCommerce sidebar hook removed — sidebar renders inside the layout. */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * Open the two-column shop layout after the breadcrumb.
 */
function mironebd_shop_layout_open() {
	if ( mironebd_has_shop_sidebar() ) {
		echo '<div class="shop-layout"><div class="shop-main">';
	}
}
add_action( 'woocommerce_before_main_content', 'mironebd_shop_layout_open', 30 );

/**
 * Close products column, render sidebar, close layout — before wrapper end.
 */
function mironebd_shop_layout_close() {
	if ( mironebd_has_shop_sidebar() ) {
		echo '</div><aside class="shop-sidebar">';
		dynamic_sidebar( 'sidebar-shop' );
		echo '</aside></div>';
	}
}
add_action( 'woocommerce_after_main_content', 'mironebd_shop_layout_close', 5 );

/**
 * Add "Buy Now" button next to Add to Cart on single product.
 */
function mironebd_buy_now_button() {
	if ( ! get_theme_mod( 'mironebd_buy_now', true ) ) {
		return;
	}
	// Hidden add-to-cart field: browsers only send the CLICKED submit button's
	// name+value, so without this the Buy Now click never reaches WC's
	// add-to-cart handler (needs $_REQUEST['add-to-cart']).
	global $product;
	if ( $product ) {
		echo '<input type="hidden" name="add-to-cart" value="' . esc_attr( $product->get_id() ) . '">';
	}
	echo '<button type="submit" name="mironebd_buy_now" value="1" class="single_buy_now button alt">' . esc_html( get_theme_mod( 'mironebd_buy_now_text', __( 'Buy Now', 'custom-theme' ) ) ) . '</button>';
}
add_action( 'woocommerce_after_add_to_cart_button', 'mironebd_buy_now_button' );

/**
 * Loop "Buy Now" button — simple products only (variables need option choice).
 */
function mironebd_loop_buy_now( $button, $product ) {
	if ( ! get_theme_mod( 'mironebd_buy_now', true ) || ! $product instanceof WC_Product ) {
		return $button;
	}
	$label = get_theme_mod( 'mironebd_buy_now_text', __( 'Buy Now', 'custom-theme' ) );
	if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		// rel="nofollow" — this GET mutates the cart; crawlers following it
		// create real cart adds (and fake server-side tracking events).
		$button .= sprintf(
			' <a href="%s" class="button buy-now-btn" rel="nofollow">%s</a>',
			esc_url( add_query_arg( array( 'add-to-cart' => $product->get_id(), 'buy_now' => 1 ), wc_get_checkout_url() ) ),
			esc_html( $label )
		);
	} elseif ( $product->is_type( array( 'variable', 'grouped', 'external' ) ) ) {
		$button .= sprintf(
			' <a href="%s" class="button buy-now-btn">%s</a>',
			esc_url( $product->get_permalink() ),
			esc_html( $label )
		);
	}
	return $button;
}
add_filter( 'woocommerce_loop_add_to_cart_link', 'mironebd_loop_buy_now', 10, 2 );

/**
 * Product card element toggles + single product customization.
 */
function mironebd_product_tweaks() {
	// Star rating on cards.
	if ( ! get_theme_mod( 'mironebd_card_show_rating', true ) ) {
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	}
	// Sale badge on cards.
	if ( ! get_theme_mod( 'mironebd_card_show_sale', true ) ) {
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
	}
	// "NEW" badge handled via CSS class; gallery features toggles.
	if ( ! get_theme_mod( 'mironebd_sp_gallery_zoom', false ) ) {
		remove_theme_support( 'wc-product-gallery-zoom' );
	}
	if ( ! get_theme_mod( 'mironebd_sp_gallery_lightbox', false ) ) {
		remove_theme_support( 'wc-product-gallery-lightbox' );
	}
	// Hide categories row in product meta (body class → CSS).
	if ( is_product() && ! get_theme_mod( 'mironebd_sp_show_cats', true ) ) {
		add_filter(
			'body_class',
			function ( $c ) {
				$c[] = 'hide-cats-meta';
				return $c;
			}
		);
	}
}
add_action( 'wp', 'mironebd_product_tweaks' );

/**
 * Hide SKU on single product meta (meta renders after this hook).
 */
function mironebd_product_meta_toggle() {
	if ( ! is_product() ) {
		return;
	}
	if ( ! get_theme_mod( 'mironebd_sp_show_sku', true ) ) {
		add_filter( 'wc_product_sku_enabled', '__return_false' );
	}
}
add_action( 'woocommerce_single_product_summary', 'mironebd_product_meta_toggle', 1 );

/**
 * Product tabs visibility toggles.
 */
function mironebd_product_tabs_toggle( $tabs ) {
	if ( ! get_theme_mod( 'mironebd_tab_description', true ) ) {
		unset( $tabs['description'] );
	}
	if ( ! get_theme_mod( 'mironebd_tab_additional', true ) ) {
		unset( $tabs['additional_information'] );
	}
	if ( ! get_theme_mod( 'mironebd_tab_reviews', true ) ) {
		unset( $tabs['reviews'] );
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'mironebd_product_tabs_toggle', 98 );

/**
 * Compact description preview — the Description tab's full content used to
 * push every section below it off-screen. Replaces the tab callback with a
 * height-capped scroll box + expand/collapse button (labels and height are
 * Customizer-controlled). Runs at 99 so the visibility toggles above win —
 * a removed tab is never re-added.
 *
 * @param array $tabs WooCommerce product tabs.
 * @return array
 */
function custom_theme_dp_tab( $tabs ) {
	if ( ! isset( $tabs['description'] ) || ! is_array( $tabs['description'] ) ) {
		return $tabs;
	}
	$label = trim( (string) get_theme_mod( 'mironebd_dp_tab_label', '' ) );
	if ( '' !== $label ) {
		$tabs['description']['title'] = $label;
	}
	if ( get_theme_mod( 'mironebd_dp_compact', true ) ) {
		$tabs['description']['callback'] = 'custom_theme_dp_tab_render';
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'custom_theme_dp_tab', 99 );

/**
 * Description panel body — scrollable preview box + toggle button. The
 * button labels ride in data attributes so main.js needs no localization.
 */
function custom_theme_dp_tab_render() {
	$more = get_theme_mod( 'mironebd_dp_more_label', __( 'Read full description', 'custom-theme' ) );
	$less = get_theme_mod( 'mironebd_dp_less_label', __( 'Show less', 'custom-theme' ) );
	echo '<div class="ct-desc-preview"><div class="ct-desc-body">';
	the_content();
	echo '</div>';
	printf(
		'<button type="button" class="ct-desc-toggle" data-more="%s" data-less="%s"><span class="ct-desc-label">%s</span><span class="ct-acc-chev" aria-hidden="true"></span></button>',
		esc_attr( $more ),
		esc_attr( $less ),
		esc_html( $more )
	);
	echo '</div>';
}

/**
 * Related products count.
 */
function mironebd_related_count( $args ) {
	$args['posts_per_page'] = (int) get_theme_mod( 'mironebd_related_count', 4 );
	$args['columns']        = (int) get_theme_mod( 'mironebd_related_count', 4 );
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'mironebd_related_count' );

/**
 * Hide Related products entirely (Customizer → Single Product Page).
 * Detaches WC's own hook rather than filtering args — cleaner than
 * rendering an empty section, and fully reversible.
 */
function mironebd_related_hide() {
	if ( is_product() && get_theme_mod( 'mironebd_related_hide', false ) ) {
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	}
}
add_action( 'wp', 'mironebd_related_hide' );

/**
 * Related-products source (Customizer → Product → "Related products
 * category"): '' = WC default (own categories + shared tags), 'own' =
 * product's own categories only, or a product_cat term id = pin every
 * product page's Related list to that one category.
 */
function mironebd_related_cat_terms( $terms ) {
	$cat = get_theme_mod( 'mironebd_related_cat', '' );
	if ( ctype_digit( (string) $cat ) && (int) $cat ) {
		$terms = array( (int) $cat );
	}
	return $terms;
}
add_filter( 'woocommerce_get_related_product_cat_terms', 'mironebd_related_cat_terms' );

/**
 * Tag-matching is dropped whenever the merchant narrows the source —
 * 'own' sticks to the product's categories, a pinned term id would
 * otherwise still leak tag-matched products into the list.
 */
function mironebd_related_by_tag( $by_tag ) {
	$cat = get_theme_mod( 'mironebd_related_cat', '' );
	if ( 'own' === $cat || ( ctype_digit( (string) $cat ) && (int) $cat ) ) {
		return false;
	}
	return $by_tag;
}
add_filter( 'woocommerce_product_related_posts_relate_by_tag', 'mironebd_related_by_tag' );

/**
 * Redirect "Buy Now" to checkout — covers both the single-product POST submit
 * (which never triggers woocommerce_add_to_cart_redirect when WC is set to
 * stay on the product page) and the shop-loop ?add-to-cart=ID&buy_now=1 link.
 * Runs at wp_loaded(25), right after WC_Form_Handler::add_to_cart_action (20).
 */
/**
 * Clear stale session notices BEFORE WC's add-to-cart handler runs on a
 * Buy Now request. Error notices persist in the session across requests —
 * leftover checkout errors (e.g. "enter an address") would otherwise make
 * the redirect check below fail forever and bounce buyers back here.
 */
function mironebd_buy_now_clear_stale_notices() {
	if ( ( isset( $_REQUEST['mironebd_buy_now'] ) || isset( $_REQUEST['buy_now'] ) ) && function_exists( 'wc_clear_notices' ) ) {
		wc_clear_notices();
	}
}
add_action( 'wp_loaded', 'mironebd_buy_now_clear_stale_notices', 15 );

function mironebd_buy_now_checkout_redirect() {
	$flag = isset( $_REQUEST['mironebd_buy_now'] ) || isset( $_REQUEST['buy_now'] );
	if ( ! $flag || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	if ( WC()->cart->is_empty() || wc_notice_count( 'error' ) > 0 ) {
		return;
	}
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}
add_action( 'wp_loaded', 'mironebd_buy_now_checkout_redirect', 25 );

/**
 * Hook into WC's own add-to-cart redirect so "Buy Now" reaches checkout even
 * when the site has "Redirect to the cart page after successful addition"
 * ON — in that mode WC exits at wp_loaded:20 before our wp_loaded:25 hook.
 */
function mironebd_buy_now_redirect_url( $url ) {
	if ( isset( $_REQUEST['mironebd_buy_now'] ) || isset( $_REQUEST['buy_now'] ) ) {
		return wc_get_checkout_url();
	}
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'mironebd_buy_now_redirect_url' );

/**
 * Keep compliant crawlers off WooCommerce mutation endpoints — every
 * ?add-to-cart/?buy_now hit creates a real cart add plus a server-side
 * tracking event, with no human intent behind it.
 */
function mironebd_robots_txt( $output ) {
	$output .= "Disallow: /*?add-to-cart=\n";
	$output .= "Disallow: /*&add-to-cart=\n";
	$output .= "Disallow: /*buy_now=\n";
	$output .= "Disallow: /*?ct_preload=\n";
	$output .= "Disallow: /*&ct_preload=\n";
	return $output;
}
add_filter( 'robots_txt', 'mironebd_robots_txt' );

/**
 * Hard-block known crawlers on the mutation endpoints. LiteSpeed already
 * 403s the obvious fake-Chrome swarm, but well-behaved crawlers
 * (meta-externalagent, Dataprovider & co.) still get through — runs at
 * wp_loaded:5, before WC's add_to_cart_action (20) and the buy-now
 * handlers (15/25), so the cart is never touched.
 */
function mironebd_block_crawler_cart_gets() {
	if ( empty( $_GET['add-to-cart'] ) && empty( $_GET['buy_now'] ) && empty( $_GET['mironebd_buy_now'] ) && empty( $_GET['ct_preload'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	if ( '' !== $ua && preg_match( '/meta-externalagent|facebookexternalhit|dataprovider|bytespider|amazonbot|petalbot|gptbot|ccbot|claudebot|semrushbot|ahrefsbot|mj12bot|dotbot/i', $ua ) ) {
		wp_die( 'Forbidden', 'Forbidden', array( 'response' => 403 ) );
	}
}
add_action( 'wp_loaded', 'mironebd_block_crawler_cart_gets', 5 );

/**
 * Ad-landing cart preloader — `?ct_preload=ID` fills the visitor's cart
 * WITHOUT firing woocommerce_add_to_cart, so tracking plugins (PYS/CAPI)
 * never see the add. Ad clicks produce zero AddToCart events and the
 * metric stays a real-intent signal. For variable products pass
 * variation_id + attribute_* like a normal add-to-cart.
 */
function mironebd_preload_cart() {
	if ( is_admin() || empty( $_GET['ct_preload'] ) || ! function_exists( 'wc_get_product' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$pid     = absint( wp_unslash( $_GET['ct_preload'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$product = wc_get_product( $pid );
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}

	$qty = isset( $_GET['ct_qty'] ) ? max( 1, absint( wp_unslash( $_GET['ct_qty'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$vid = isset( $_GET['variation_id'] ) ? absint( wp_unslash( $_GET['variation_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// Variable product — the variation must be present and belong to this
	// parent, or the cart silently books the wrong item.
	$order_product = $product;
	$add_args      = array();
	if ( $product->is_type( 'variable' ) ) {
		if ( ! $vid ) {
			return;
		}
		$variation = wc_get_product( $vid );
		if ( ! $variation || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== (int) $product->get_id() || ! $variation->is_purchasable() ) {
			return;
		}
		$order_product = $variation;
		$attrs         = array();
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 0 === strpos( $k, 'attribute_' ) && '' !== $v ) {
				$attrs[ sanitize_title( wp_unslash( $k ) ) ] = sanitize_text_field( wp_unslash( $v ) );
			}
		}
		if ( $attrs ) {
			$add_args['variation'] = $attrs;
		}
	}

	if ( function_exists( 'wc_load_cart' ) && ! WC()->cart ) {
		wc_load_cart();
	}
	if ( ! WC()->cart ) {
		return;
	}

	// Mute every woocommerce_add_to_cart listener for this one call —
	// tracking pipelines ride that hook; the cart add itself stays real.
	remove_all_actions( 'woocommerce_add_to_cart' );
	WC()->cart->add_to_cart( $pid, $qty, $vid, isset( $add_args['variation'] ) ? $add_args['variation'] : array() );
	if ( function_exists( 'wc_add_notice' ) ) {
		wc_add_notice(
			sprintf(
				/* translators: %s: product name */
				__( '"%s" has been added to your cart.', 'custom-theme' ),
				esc_html( $order_product->get_name() )
			),
			'success'
		);
	}
}
add_action( 'wp_loaded', 'mironebd_preload_cart', 6 );

/**
 * Trust badges under the buy buttons — high-converting for COD stores.
 */
function custom_theme_product_trust_badges() {
	if ( ! get_theme_mod( 'mironebd_sp_trust_badges', true ) ) {
		return;
	}
	$badges = array(
		get_theme_mod( 'mironebd_sp_badge_1', __( 'Cash on Delivery available', 'custom-theme' ) ),
		get_theme_mod( 'mironebd_sp_badge_2', __( 'Fast delivery — Inside & Outside Dhaka', 'custom-theme' ) ),
		get_theme_mod( 'mironebd_sp_badge_3', __( '100% authentic product', 'custom-theme' ) ),
	);
	$badges = array_filter( array_map( 'trim', $badges ) );
	if ( ! $badges ) {
		return;
	}
	echo '<ul class="ct-trust-badges">';
	foreach ( $badges as $b ) {
		echo '<li><span class="ct-badge-tick">&#10003;</span><span>' . esc_html( $b ) . '</span></li>';
	}
	echo '</ul>';
}
add_action( 'woocommerce_after_add_to_cart_form', 'custom_theme_product_trust_badges', 15 );

/**
 * Sticky mobile Add to Cart bar — keeps the buy action visible while
 * scrolling on small screens. Hidden on desktop via CSS.
 */
function custom_theme_sticky_atc_bar() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! get_theme_mod( 'mironebd_sp_sticky_atc', true ) ) {
		return;
	}
	$product = wc_get_product( get_the_ID() );
	if ( ! $product || ! $product->is_purchasable() ) {
		return;
	}
	// COD-first landing mode — the sticky button scrolls to the Quick Order
	// form instead of clicking Add to Cart (JS reads data-mode).
	$qo_mode = 'qo' === get_theme_mod( 'mironebd_pl_sticky_mode', 'atc' )
		&& function_exists( 'custom_theme_quick_order_enabled' )
		&& custom_theme_quick_order_enabled();
	?>
	<div class="ct-sticky-atc" data-mode="<?php echo esc_attr( $qo_mode ? 'qo' : 'atc' ); ?>" aria-hidden="false">
		<div class="ct-sticky-atc-info">
			<span class="ct-sticky-atc-title"><?php echo esc_html( $product->get_name() ); ?></span>
			<span class="ct-sticky-atc-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
		</div>
		<button type="button" class="ct-sticky-atc-btn"><?php echo esc_html( $qo_mode ? get_theme_mod( 'mironebd_pl_cta_text', __( 'Order Now', 'custom-theme' ) ) : __( 'Add to Cart', 'custom-theme' ) ); ?></button>
	</div>
	<?php
}
add_action( 'wp_footer', 'custom_theme_sticky_atc_bar' );

/**
 * Gallery layout — "below" (default thumbs row) or a vertical thumb column
 * beside the main image. Applied as a class on the gallery wrapper.
 *
 * @param string[] $classes Gallery wrapper classes.
 */
function custom_theme_gallery_layout_class( $classes ) {
	$layout = get_theme_mod( 'mironebd_gallery_layout', 'below' );
	if ( in_array( $layout, array( 'left', 'right' ), true ) ) {
		$classes[] = 'ct-gallery-' . $layout;
	}
	return $classes;
}
add_filter( 'woocommerce_single_product_image_gallery_classes', 'custom_theme_gallery_layout_class' );

/**
 * Price hook sticker — a short offer line rendered right beside the price
 * ("Big Blast", "New Arrival"). Per-product _ct_price_hook (Landing Content
 * meta box) wins over the global Customizer text. Plain text only — no
 * pricing logic, so it can never clash with WC's own offer display.
 */
function custom_theme_price_hook() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$text = trim( (string) get_post_meta( $product->get_id(), '_ct_price_hook', true ) );
	if ( '' === $text ) {
		$text = trim( (string) get_theme_mod( 'mironebd_sp_price_hook', '' ) );
	}
	if ( '' === $text ) {
		return;
	}
	echo '<span class="ct-price-hook">' . esc_html( $text ) . '</span>';
}
add_action( 'woocommerce_single_product_summary', 'custom_theme_price_hook', 11 );

/**
 * Savings bar — "N% OFF" chip + "You save {amount}" directly under the
 * price. Variable products emit a hidden container instead: WC resolves
 * the chosen variation's price client-side, so main.js fills the bar on
 * found_variation using the currency format carried in data-* attrs.
 */
function custom_theme_save_bar() {
	global $product;
	if ( ! is_product() || ! get_theme_mod( 'mironebd_sp_save_bar', true ) || ! $product instanceof WC_Product ) {
		return;
	}
	$label = get_theme_mod( 'mironebd_sp_save_label', __( 'You save', 'custom-theme' ) );
	if ( $product->is_type( 'variable' ) ) {
		printf(
			'<div class="ct-save-bar ct-save-var" hidden data-label="%1$s" data-symbol="%2$s" data-decimals="%3$d" data-tsep="%4$s" data-dsep="%5$s"><span class="ct-save-off"></span><span class="ct-save-txt"></span></div>',
			esc_attr( $label ),
			esc_attr( get_woocommerce_currency_symbol() ),
			esc_attr( wc_get_price_decimals() ),
			esc_attr( wc_get_price_thousand_separator() ),
			esc_attr( wc_get_price_decimal_separator() )
		);
		return;
	}
	if ( ! $product->is_on_sale() ) {
		return;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
		return;
	}
	$percent = round( ( ( $regular - $sale ) / $regular ) * 100 );
	printf(
		'<div class="ct-save-bar"><span class="ct-save-off">%1$s</span><span class="ct-save-txt">%2$s <strong>%3$s</strong></span></div>',
		esc_html( $percent ) . '% ' . esc_html__( 'OFF', 'custom-theme' ),
		esc_html( $label ),
		wp_kses_post( wc_price( $regular - $sale ) )
	);
}
add_action( 'woocommerce_single_product_summary', 'custom_theme_save_bar', 12 );

/**
 * First-party ad attribution — hidden fields filled by JS from URL params
 * (utm_*, fbclid, gclid) + localStorage. Order meta survives pixel/ad-blocker
 * gaps so COD orders can be attributed to the campaign that brought them.
 */
function custom_theme_attribution_fields() {
	$params = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid', 'ct_landing' );
	foreach ( $params as $p ) {
		echo '<input type="hidden" name="ct_' . esc_attr( $p ) . '" class="ct-utm" data-param="' . esc_attr( $p ) . '" value="">';
	}
}
add_action( 'woocommerce_checkout_after_customer_details', 'custom_theme_attribution_fields' );

/**
 * Save the attribution params into order meta.
 *
 * @param WC_Order $order Order object.
 */
function custom_theme_capture_attribution( $order ) {
	$params = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid', 'ct_landing' );
	foreach ( $params as $p ) {
		$key = 'ct_' . $p;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST[ $key ] ) && '' !== $_POST[ $key ] ) {
			$order->update_meta_data( '_' . $p, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	// Meta click cookies — _fbp is set by the pixel, _fbc mirrors the fbclid
	// URL param. Stored on the order so any server-side CAPI sender can match
	// the browser event later. Values like fb.1.xxx.yyy need dots preserved,
	// so a plain whitelist beats sanitize_key here.
	foreach ( array( '_fbp', '_fbc' ) as $ck ) {
		$cv = isset( $_COOKIE[ $ck ] ) ? preg_replace( '/[^A-Za-z0-9._-]/', '', wp_unslash( $_COOKIE[ $ck ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $cv ) {
			$order->update_meta_data( $ck, $cv );
		}
	}
}
add_action( 'woocommerce_checkout_create_order', 'custom_theme_capture_attribution' );

/**
 * Show attribution data on the admin order screen.
 *
 * @param WC_Order $order Order object.
 */
function custom_theme_admin_order_attribution( $order ) {
	if ( ! get_theme_mod( 'mironebd_show_order_attribution', true ) ) {
		return;
	}
	$out = array();
	$src = (string) $order->get_meta( '_order_source' );
	if ( '' !== $src ) {
		$out[] = '<strong>' . esc_html__( 'source', 'custom-theme' ) . ':</strong> ' . esc_html( 'quick_order' === $src ? __( 'Quick Order', 'custom-theme' ) : __( 'Checkout', 'custom-theme' ) );
	}
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid', 'ct_landing', 'fbp', 'fbc' ) as $p ) {
		$v = $order->get_meta( '_' . $p );
		if ( '' !== (string) $v ) {
			$out[] = '<strong>' . esc_html( $p ) . ':</strong> ' . esc_html( $v );
		}
	}
	if ( $out ) {
		echo '<div class="ct-order-attribution"><h4>' . esc_html__( 'Ad attribution', 'custom-theme' ) . '</h4><p>' . implode( '<br>', $out ) . '</p></div>';
	}
}
add_action( 'woocommerce_admin_order_data_after_order_details', 'custom_theme_admin_order_attribution' );

/**
 * Order source tagging — "quick_order" set by the quick-order handler,
 * everything else defaults to "checkout".
 */
function custom_theme_tag_checkout_order( $order ) {
	if ( '' === (string) $order->get_meta( '_order_source' ) ) {
		$order->update_meta_data( '_order_source', 'checkout' );
	}
}
add_action( 'woocommerce_checkout_create_order', 'custom_theme_tag_checkout_order' );

/**
 * "Source" column in the admin orders list — works on both the legacy
 * posts table and the HPOS wc-orders table.
 */
function custom_theme_order_source_column( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'order_status' === $key ) {
			$new['ct_source'] = __( 'Source', 'custom-theme' );
		}
	}
	if ( ! isset( $new['ct_source'] ) ) {
		$new['ct_source'] = __( 'Source', 'custom-theme' );
	}
	return $new;
}
add_filter( 'manage_edit-shop_order_columns', 'custom_theme_order_source_column' );
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'custom_theme_order_source_column' );

/**
 * Render the source badge for one row.
 */
function custom_theme_order_source_value( $column, $order ) {
	if ( 'ct_source' !== $column || ! $order instanceof WC_Order ) {
		return;
	}
	$src    = (string) $order->get_meta( '_order_source' );
	$styles = array(
		'quick_order' => array( 'ct-src-quick', __( 'Quick Order', 'custom-theme' ) ),
		'recovered'   => array( 'ct-src-recovered', __( 'Recovered', 'custom-theme' ) ),
	);
	$style  = isset( $styles[ $src ] ) ? $styles[ $src ] : array( 'ct-src-checkout', __( 'Checkout', 'custom-theme' ) );
	printf(
		'<span class="ct-src-badge %s">%s</span>',
		esc_attr( $style[0] ),
		esc_html( $style[1] )
	);
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'custom_theme_order_source_value', 10, 2 );

/**
 * Legacy posts table passes a post ID instead of an order object.
 */
function custom_theme_order_source_legacy( $column, $post_id ) {
	custom_theme_order_source_value( $column, wc_get_order( $post_id ) );
}
add_action( 'manage_shop_order_posts_custom_column', 'custom_theme_order_source_legacy', 10, 2 );

/**
 * Filter dropdown — "All sources / Checkout / Quick Order" above the list.
 */
function custom_theme_order_source_dropdown( $post_type = '' ) {
	if ( '' !== $post_type && 'shop_order' !== $post_type ) {
		return;
	}
	$current = isset( $_GET['ct_source'] ) ? sanitize_text_field( wp_unslash( $_GET['ct_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$opts    = array(
		''            => __( 'All sources', 'custom-theme' ),
		'checkout'    => __( 'Checkout', 'custom-theme' ),
		'quick_order' => __( 'Quick Order', 'custom-theme' ),
		'recovered'   => __( 'Recovered', 'custom-theme' ),
	);
	echo '<select name="ct_source">';
	foreach ( $opts as $val => $label ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $val ), selected( $current, $val, false ), esc_html( $label ) );
	}
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'custom_theme_order_source_dropdown' );
add_action( 'woocommerce_order_list_table_restrict_manage_posts', 'custom_theme_order_source_dropdown' );

/**
 * Apply the source filter — legacy posts-table path.
 */
function custom_theme_order_source_filter( $query ) {
	if ( ! is_admin() || empty( $_GET['ct_source'] ) || 'shop_order' !== $query->get( 'post_type' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$src = sanitize_text_field( wp_unslash( $_GET['ct_source'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $src, array( 'checkout', 'quick_order', 'recovered' ), true ) ) {
		$query->set(
			'meta_query',
			array(
				array(
					'key'   => '_order_source',
					'value' => $src,
				),
			)
		);
	}
}
add_action( 'pre_get_posts', 'custom_theme_order_source_filter' );

/**
 * Apply the source filter — HPOS wc-orders table path.
 *
 * @param array $clauses SQL clauses for the orders table query.
 */
function custom_theme_order_source_clauses( $clauses ) {
	if ( empty( $_GET['ct_source'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $clauses;
	}
	$src = sanitize_text_field( wp_unslash( $_GET['ct_source'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $src, array( 'checkout', 'quick_order', 'recovered' ), true ) ) {
		return $clauses;
	}
	global $wpdb;
	$join              = isset( $clauses['join'] ) ? $clauses['join'] : '';
	$where             = isset( $clauses['where'] ) ? $clauses['where'] : '';
	$clauses['join']   = $join . " INNER JOIN {$wpdb->prefix}wc_orders_meta AS ct_src_meta ON (ct_src_meta.order_id = wc_orders.id AND ct_src_meta.meta_key = '_order_source')";
	$clauses['where']  = $where . $wpdb->prepare( ' AND ct_src_meta.meta_value = %s', $src );
	return $clauses;
}
add_filter( 'woocommerce_orders_table_query_clauses', 'custom_theme_order_source_clauses' );

/**
 * Tiny badge style on admin order screens (front-end CSS never loads there).
 */
function custom_theme_order_source_admin_css() {
	echo '<style>.ct-src-badge{display:inline-block;padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600}.ct-src-quick{background:#ff9b05;color:#fff}.ct-src-checkout{background:#e8f0fe;color:#1a73e8}.ct-src-recovered{background:#e6f4ea;color:#137333}</style>';
}
add_action( 'admin_head', 'custom_theme_order_source_admin_css' );

/**
 * Breadcrumb visibility — Customizer > Single Product Page.
 */
function custom_theme_breadcrumb_control() {
	$mode = get_theme_mod( 'mironebd_breadcrumb', 'show' );
	if ( 'hide_all' === $mode || ( 'hide_product' === $mode && is_product() ) ) {
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	}
}
add_action( 'wp', 'custom_theme_breadcrumb_control' );
