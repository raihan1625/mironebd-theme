<?php
/**
 * Native tracking module — Meta Pixel + Conversions API, GA4, GTM.
 *
 * Replaces PixelYourSite: structured Customizer fields instead of raw
 * snippet pastes, deterministic event IDs, and CAPI server events that
 * dedupe against the browser pixel.
 *
 * Event design (LiteSpeed-aware):
 *  - PageView            browser, via the pixel init snippet.
 *  - ViewContent         browser only — product-level data is identical
 *                        for every visitor, so it is cache-safe to print.
 *  - AddToCart           server-only CAPI. Fires at the earliest intent
 *                        signal — an order-CTA click (ct_trk_intent AJAX),
 *                        gated client-side to ≥10s + one engagement
 *                        interaction so visual-check taps stay out —
 *                        then woocommerce_add_to_cart reuses the same
 *                        event ID, so a real add dedupes against the
 *                        intent (one ATC per session+product+day).
 *                        ct_preload stays muted.
 *  - InitiateCheckout    server-only CAPI. Same merge: name+phone
 *                        forming in the Quick Order form (intent ping),
 *                        the QO submit handler and the checkout-render
 *                        hook share one event ID (one IC per session+day).
 *  - Purchase            browser + CAPI pair sharing ct-purchase-{order_id}
 *                        stored in _ct_purchase_event_id at order creation.
 *
 * Meta events fall back to browser-only when a pixel ID exists but no CAPI
 * token — the mode flag reaches main.js via window.ctTrk (same for every
 * visitor, so safe inside cached HTML).
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether this site runs on a non-production environment. LocalWP sets
 * WP_ENVIRONMENT_TYPE=local in wp-config; an unset constant defaults to
 * 'production', so live installs are never affected unless the constant
 * is deliberately set. Dev copies must never fire the live pixel or
 * CAPI — Meta's domain allow list drops their browser events, but
 * nothing filters a server-side Purchase sent from a test order.
 *
 * @return bool
 */
function custom_theme_trk_local_env() {
	return in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true );
}

/**
 * Master gate — module toggle ON and no known tracking plugin active.
 * While PixelYourSite/Facebook-for-WooCommerce/GTM4WP runs, every theme
 * channel stays silent or each event double-counts.
 *
 * @return bool
 */
function custom_theme_trk_enabled() {
	if ( custom_theme_trk_local_env() ) {
		return false;
	}
	if ( ! get_theme_mod( 'mironebd_trk_enabled', false ) ) {
		return false;
	}
	if ( function_exists( 'custom_theme_tracking_plugin_active' ) && custom_theme_tracking_plugin_active() ) {
		return false;
	}
	return true;
}

/**
 * Validated Meta pixel ID (digits only).
 *
 * @return string
 */
function custom_theme_trk_pixel_id() {
	$id = trim( (string) get_theme_mod( 'mironebd_trk_pixel_id', '' ) );
	return preg_match( '/^\d{5,20}$/', $id ) ? $id : '';
}

/**
 * CAPI access token — read-only here, never printed.
 *
 * @return string
 */
function custom_theme_trk_capi_token() {
	return trim( (string) get_theme_mod( 'mironebd_trk_capi_token', '' ) );
}

/**
 * Whether server-side CAPI events can be sent (pixel + token + enabled).
 *
 * @return bool
 */
function custom_theme_trk_capi_active() {
	return custom_theme_trk_enabled() && '' !== custom_theme_trk_pixel_id() && '' !== custom_theme_trk_capi_token();
}

/**
 * content_id for event payloads — product/variation ID or SKU, per the
 * merchant's catalog-feed identifier (Customizer select).
 *
 * @param WC_Product $product Product object.
 * @return string
 */
function custom_theme_trk_content_id( $product ) {
	if ( 'sku' === get_theme_mod( 'mironebd_trk_content_id', 'id' ) ) {
		$sku = $product->get_sku();
		if ( '' !== $sku ) {
			return $sku;
		}
	}
	return (string) $product->get_id();
}

/**
 * Validated GA4 / GTM container IDs.
 *
 * @param string $mod Theme mod name.
 * @param string $pat Validation regex.
 * @return string
 */
function custom_theme_trk_tag_id( $mod, $pat ) {
	$id = strtoupper( trim( (string) get_theme_mod( $mod, '' ) ) );
	return preg_match( $pat, $id ) ? $id : '';
}

/**
 * Print the tag loader snippets + the cache-safe JS config object.
 * Runs early in wp_head — before the merchant-paste ct_head_code block.
 */
function custom_theme_trk_head() {
	if ( ! custom_theme_trk_enabled() ) {
		return;
	}
	$pixel = custom_theme_trk_pixel_id();
	$ga4   = custom_theme_trk_tag_id( 'mironebd_trk_ga4_id', '/^G-[A-Z0-9]{4,}$/' );
	$gtm   = custom_theme_trk_tag_id( 'mironebd_trk_gtm_id', '/^GTM-[A-Z0-9]{4,}$/' );

	// Tells main.js how to fire dynamic events. 'server' = CAPI owns the
	// Meta funnel events (browser stays quiet to keep one event per
	// action); 'browser' = pixel-only mode, fbq fires them; 'off' = no
	// Meta channel at all. Same value for every visitor — cache-safe.
	$meta_mode = '' === $pixel ? 'off' : ( '' !== custom_theme_trk_capi_token() ? 'server' : 'browser' );
	echo '<script>window.ctTrk=' . wp_json_encode(
		array(
			'metaMode' => $meta_mode,
			'intent'   => (bool) get_theme_mod( 'mironebd_trk_intent', true ),
		)
	) . ';</script>' . "\n";

	if ( '' !== $pixel ) {
		?>
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '<?php echo esc_js( $pixel ); ?>');
fbq('track', 'PageView');
</script>
		<?php
	}
	if ( '' !== $gtm ) {
		?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','<?php echo esc_js( $gtm ); ?>');</script>
		<?php
	}
	if ( '' !== $ga4 && '' === $gtm ) {
		// GA4 direct-tag only when no GTM container — a merchant using GTM
		// attaches GA4 inside the container; loading both double-counts.
		?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga4 ); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '<?php echo esc_js( $ga4 ); ?>');
</script>
		<?php
	}
}
add_action( 'wp_head', 'custom_theme_trk_head', 4 );

/**
 * GTM noscript iframe — required half of the container snippet.
 */
function custom_theme_trk_body_open() {
	if ( ! custom_theme_trk_enabled() ) {
		return;
	}
	$gtm = custom_theme_trk_tag_id( 'mironebd_trk_gtm_id', '/^GTM-[A-Z0-9]{4,}$/' );
	if ( '' !== $gtm ) {
		echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $gtm ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}
}
add_action( 'wp_body_open', 'custom_theme_trk_body_open' );

/**
 * Print product data for the browser ViewContent / view_item events.
 * Product-level values are identical for every visitor — safe inside
 * LiteSpeed-cached HTML (unlike anything session- or user-scoped).
 */
function custom_theme_trk_product_data() {
	if ( ! custom_theme_trk_enabled() || ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	global $product;
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product ) {
		return;
	}
	// Variable products: the feed usually lists each variation as its own
	// catalog item (the Purchase/ATC events send the variation id), while
	// ViewContent only knows the parent. Sending the parent PLUS every
	// variation id lets the catalog match whatever the feed exported —
	// otherwise "viewed but didn't buy" retargeting silently breaks on
	// variable products.
	$cids = array( custom_theme_trk_content_id( $product ) );
	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $vid ) {
			$vp = wc_get_product( $vid );
			if ( $vp ) {
				$cids[] = custom_theme_trk_content_id( $vp );
			}
		}
	}
	$data = array(
		'id'       => (int) $product->get_id(),
		'cid'      => custom_theme_trk_content_id( $product ),
		'cids'     => array_slice( array_values( array_unique( $cids ) ), 0, 10 ),
		'name'     => $product->get_name(),
		'price'    => (float) $product->get_price(),
		'currency' => get_woocommerce_currency(),
	);
	echo '<script>window.ctProduct=' . wp_json_encode( $data ) . ';</script>' . "\n";
}
add_action( 'wp_head', 'custom_theme_trk_product_data' );

/**
 * Common user_data for CAPI events fired during a live request —
 * client IP/UA plus the _fbp/_fbc click cookies when present.
 *
 * @return array
 */
function custom_theme_trk_user_data() {
	$d   = array();
	$ip  = function_exists( 'custom_theme_client_ip' ) ? custom_theme_client_ip() : '';
	$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$ref = wp_get_raw_referer();
	if ( '' !== $ip ) {
		$d['client_ip_address'] = $ip;
	}
	if ( '' !== $ua ) {
		$d['client_user_agent'] = $ua;
	}
	if ( $ref ) {
		$d['event_source_url'] = esc_url_raw( $ref );
	}
	foreach ( array( '_fbp' => 'fbp', '_fbc' => 'fbc' ) as $ck => $k ) {
		$cv = isset( $_COOKIE[ $ck ] ) ? preg_replace( '/[^A-Za-z0-9._-]/', '', wp_unslash( $_COOKIE[ $ck ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $cv ) {
			$d[ $k ] = $cv;
		}
	}
	// EMQ boost — a stable per-visitor external_id and the store country
	// let Meta match pre-checkout events (ATC/IC) that carry no contact
	// data yet. Purchase overrides external_id with the billing email.
	if ( function_exists( 'WC' ) && WC()->session ) {
		$sid = (string) WC()->session->get_customer_id();
		if ( '' !== $sid ) {
			$d['external_id'] = hash( 'sha256', 'wc-' . $sid );
		}
	}
	$cty = function_exists( 'WC' ) && WC()->countries ? strtolower( (string) WC()->countries->get_base_country() ) : '';
	if ( '' !== $cty ) {
		$d['country'] = hash( 'sha256', $cty );
	}
	return $d;
}

/**
 * Send one event to the Meta Conversions API.
 *
 * @param string $event_name  Standard event name (AddToCart, Purchase...).
 * @param string $event_id    Deterministic ID shared with the browser pair.
 * @param array  $custom_data value/currency/content_ids payload.
 * @param array  $user_data   client_ip/user_agent/fbp/fbc/em/ph.
 * @return bool True on a 2xx response.
 */
function custom_theme_trk_capi_send( $event_name, $event_id, $custom_data = array(), $user_data = array() ) {
	$pixel = custom_theme_trk_pixel_id();
	$token = custom_theme_trk_capi_token();
	if ( ! custom_theme_trk_enabled() || '' === $pixel || '' === $token ) {
		return false;
	}
	$source_url = isset( $user_data['event_source_url'] ) ? $user_data['event_source_url'] : '';
	unset( $user_data['event_source_url'] );
	$event = array(
		'event_name'    => $event_name,
		'event_time'    => time(),
		'event_id'      => $event_id,
		'action_source' => 'website',
		'user_data'     => $user_data,
	);
	if ( '' !== $source_url ) {
		$event['event_source_url'] = $source_url;
	}
	if ( $custom_data ) {
		$event['custom_data'] = $custom_data;
	}
	$payload = array( 'data' => array( $event ) );
	$test    = trim( (string) get_theme_mod( 'mironebd_trk_capi_test', '' ) );
	if ( '' !== $test ) {
		$payload['test_event_code'] = $test;
	}
	$resp = wp_remote_post(
		'https://graph.facebook.com/v21.0/' . $pixel . '/events?access_token=' . rawurlencode( $token ),
		array(
			'timeout' => 5,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $payload ),
		)
	);
	return ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp );
}

/**
 * Visitor's WC session id — loads the cart/session when a request has
 * none yet (admin-ajax intent pings, the QO admin-post handler).
 *
 * @return string
 */
function custom_theme_trk_sid() {
	if ( function_exists( 'wc_load_cart' ) && function_exists( 'WC' ) && ! WC()->cart ) {
		wc_load_cart();
	}
	return ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get_customer_id() : '';
}

/**
 * Today's date in the site timezone — scopes the intent event IDs so a
 * next-day re-engagement counts as a fresh signal.
 *
 * @return string
 */
function custom_theme_trk_today() {
	return function_exists( 'wp_date' ) ? wp_date( 'Y-m-d' ) : gmdate( 'Y-m-d' );
}

/**
 * Deterministic AddToCart event ID — shared by the CTA-click intent ping
 * and every real add_to_cart of the same product in the same session+day,
 * so Meta collapses them into one event. Scoped to the PARENT product:
 * a CTA click made before a variation is chosen and the real add after
 * choosing one stay ONE AddToCart. A missing session id (cookies
 * blocked) gets a random scope: no dedup, but no false dedup either.
 *
 * @param string $sid WC session id (may be empty).
 * @param int    $pid Product ID (parent for variations).
 * @return string
 */
function custom_theme_trk_atc_eid( $sid, $pid ) {
	$scope = '' !== $sid && '0' !== $sid ? $sid : wp_generate_password( 16, false, false );
	return 'atc-' . substr( md5( $scope . '|' . (int) $pid . '|' . custom_theme_trk_today() ), 0, 20 );
}

/**
 * Deterministic InitiateCheckout event ID — shared by the typing intent,
 * the QO submit handler and the checkout-render hook: one IC per
 * session+day whichever path fires first.
 *
 * @param string $sid WC session id (may be empty).
 * @return string
 */
function custom_theme_trk_ic_eid( $sid ) {
	$scope = '' !== $sid && '0' !== $sid ? $sid : wp_generate_password( 16, false, false );
	return 'ic-' . substr( md5( $scope . '|' . custom_theme_trk_today() ), 0, 20 );
}

/**
 * Whether today's ATC for this product was already sent in this session —
 * the "don't even send" half of dedup (the event ID is the other half).
 * Parent-scoped like the event ID: any variation of the product counts.
 *
 * @param int $pid Product ID (parent for variations).
 * @return bool
 */
function custom_theme_trk_atc_sent( $pid ) {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return false;
	}
	return custom_theme_trk_today() === (string) WC()->session->get( 'ct_it_atc_' . (int) $pid, '' );
}

/**
 * Mark today's ATC for this product as sent.
 *
 * @param int $pid Product ID (parent for variations).
 */
function custom_theme_trk_atc_mark( $pid ) {
	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'ct_it_atc_' . (int) $pid, custom_theme_trk_today() );
	}
}

/**
 * Whether today's InitiateCheckout was already sent in this session.
 *
 * @return bool
 */
function custom_theme_trk_ic_sent() {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return false;
	}
	return custom_theme_trk_today() === (string) WC()->session->get( 'ct_it_ic', '' );
}

/**
 * Mark today's InitiateCheckout as sent.
 */
function custom_theme_trk_ic_mark() {
	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'ct_it_ic', custom_theme_trk_today() );
	}
}

/**
 * CAPI AddToCart — server-side, on WC's own add-to-cart hook. Fires for
 * every real add (loop buttons, single-product form, GET links) and for
 * the QO cart-parity call. The event ID matches the CTA-click intent's,
 * so a click then an add stays ONE AddToCart; the session flag skips the
 * send entirely when the intent already fired today. The ?ct_preload
 * ad-landing path mutes this hook on purpose — preloads stay out.
 *
 * @param string $cart_item_key Cart item key (unused — ID is pid+sid scoped).
 * @param int    $product_id    Product ID.
 * @param int    $quantity      Quantity.
 * @param int    $variation_id  Variation ID (0 for simple).
 */
function custom_theme_trk_capi_atc( $cart_item_key, $product_id, $quantity, $variation_id = 0 ) {
	if ( ! custom_theme_trk_capi_active() ) {
		return;
	}
	$product = wc_get_product( $variation_id ? $variation_id : $product_id );
	if ( ! $product ) {
		return;
	}
	if ( custom_theme_trk_atc_sent( $product_id ) ) {
		return;
	}
	if ( custom_theme_trk_capi_send(
		'AddToCart',
		custom_theme_trk_atc_eid( custom_theme_trk_sid(), $product_id ),
		array(
			'content_ids'  => array( custom_theme_trk_content_id( $product ) ),
			'content_type' => 'product',
			'value'        => round( (float) $product->get_price() * max( 1, (int) $quantity ), 2 ),
			'currency'     => get_woocommerce_currency(),
			'num_items'    => (int) $quantity,
		),
		custom_theme_trk_user_data()
	) ) {
		custom_theme_trk_atc_mark( $product_id );
	}
}
add_action( 'woocommerce_add_to_cart', 'custom_theme_trk_capi_atc', 10, 4 );

/**
 * AJAX: Meta intent events — AddToCart when an order CTA is clicked,
 * InitiateCheckout on the first keystroke in the Quick Order form.
 * No nonce (public endpoint on LiteSpeed-cached pages): the event only
 * ever reports the visitor's own session, and the once-per-day session
 * flags make a replay harmless — the same deterministic event ID just
 * dedupes at Meta.
 */
function custom_theme_trk_intent() {
	if ( ! get_theme_mod( 'mironebd_trk_intent', true ) || ! custom_theme_trk_capi_active() ) {
		wp_send_json_error( 'off' );
	}
	$intent = isset( $_POST['intent'] ) ? sanitize_key( wp_unslash( $_POST['intent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$pid    = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$vid    = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! in_array( $intent, array( 'atc', 'ic' ), true ) || ! $pid ) {
		wp_send_json_error( 'bad' );
	}
	// Lead identity — our JS always posts the localStorage ct_lead id, a
	// raw script never does. Without it a cookie-less flood would mint a
	// fresh session per ping and spray unmatched ATC/IC noise at Meta.
	$lid = isset( $_POST['lead_id'] ) ? sanitize_key( wp_unslash( $_POST['lead_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! preg_match( '/^[a-z0-9]{16,64}$/', $lid ) ) {
		wp_send_json_error( 'unverified' );
	}
	$product = wc_get_product( $vid ? $vid : $pid );
	if ( ! $product || ! $product->is_purchasable() ) {
		wp_send_json_error( 'product' );
	}
	$sid       = custom_theme_trk_sid();
	$custom    = array(
		'content_ids'  => array( custom_theme_trk_content_id( $product ) ),
		'content_type' => 'product',
		'value'        => round( (float) $product->get_price(), 2 ),
		'currency'     => get_woocommerce_currency(),
		'num_items'    => 1,
	);
	$user_data = custom_theme_trk_user_data();
	if ( 'atc' === $intent ) {
		if ( ! custom_theme_trk_atc_sent( $pid )
			&& custom_theme_trk_capi_send( 'AddToCart', custom_theme_trk_atc_eid( $sid, $pid ), $custom, $user_data ) ) {
			custom_theme_trk_atc_mark( $pid );
		}
	} elseif ( ! custom_theme_trk_ic_sent()
		&& custom_theme_trk_capi_send( 'InitiateCheckout', custom_theme_trk_ic_eid( $sid ), $custom, $user_data ) ) {
		custom_theme_trk_ic_mark();
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_ct_trk_intent', 'custom_theme_trk_intent' );
add_action( 'wp_ajax_nopriv_ct_trk_intent', 'custom_theme_trk_intent' );

/**
 * CAPI InitiateCheckout on the checkout page — the page is never
 * LiteSpeed-cached (WC pages are no-cache by default). Event ID is
 * session+day scoped and shared with the Quick Order intent path, so
 * whichever the visitor hits first is the one IC Meta counts.
 */
function custom_theme_trk_capi_ic() {
	if ( ! custom_theme_trk_capi_active() || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	// Quick-Order typing already sent today's IC for this session — the
	// shared event ID would dedupe at Meta anyway, so skip the send.
	if ( custom_theme_trk_ic_sent() ) {
		return;
	}
	$ids = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		$p = ! empty( $item['variation_id'] ) ? wc_get_product( $item['variation_id'] ) : null;
		if ( ! $p && ! empty( $item['product_id'] ) ) {
			$p = wc_get_product( $item['product_id'] );
		}
		if ( $p ) {
			$ids[] = custom_theme_trk_content_id( $p );
		}
	}
	if ( custom_theme_trk_capi_send(
		'InitiateCheckout',
		custom_theme_trk_ic_eid( WC()->session ? (string) WC()->session->get_customer_id() : '' ),
		array(
			'content_ids'  => array_slice( array_unique( $ids ), 0, 10 ),
			'content_type' => 'product',
			'value'        => round( (float) WC()->cart->get_cart_contents_total(), 2 ),
			'currency'     => get_woocommerce_currency(),
			'num_items'    => (int) WC()->cart->get_cart_contents_count(),
		),
		custom_theme_trk_user_data()
	) ) {
		custom_theme_trk_ic_mark();
	}
}
add_action( 'woocommerce_before_checkout_form', 'custom_theme_trk_capi_ic', 5 );

/**
 * CAPI InitiateCheckout for a Quick Order — called from the QO submit
 * handler just before the order is created (admin-post is uncached).
 * Skips when the typing intent already sent today's IC for this session.
 *
 * @param WC_Product $product Product/variation being ordered.
 * @param int        $qty     Quantity.
 */
function custom_theme_trk_qo_initiate( $product, $qty ) {
	if ( ! custom_theme_trk_capi_active() || ! $product || custom_theme_trk_ic_sent() ) {
		return;
	}
	if ( custom_theme_trk_capi_send(
		'InitiateCheckout',
		custom_theme_trk_ic_eid( custom_theme_trk_sid() ),
		array(
			'content_ids'  => array( custom_theme_trk_content_id( $product ) ),
			'content_type' => 'product',
			'value'        => round( (float) $product->get_price() * max( 1, (int) $qty ), 2 ),
			'currency'     => get_woocommerce_currency(),
			'num_items'    => (int) $qty,
		),
		custom_theme_trk_user_data()
	) ) {
		custom_theme_trk_ic_mark();
	}
}

/**
 * Purchase event ID + CAPI Purchase at order creation. Runs on
 * woocommerce_checkout_order_processed — the hook the QO handler and the
 * classic checkout both fire — plus the Store API equivalent for block
 * checkouts. Storing the ID on the order lets the thankyou-page browser
 * event reuse it: one deduped browser+server pair, reload-proof.
 *
 * @param WC_Order $order Order object.
 */
function custom_theme_trk_purchase( $order ) {
	if ( ! $order instanceof WC_Order || ! custom_theme_trk_enabled() ) {
		return;
	}
	$event_id = 'ct-purchase-' . $order->get_id();
	$order->update_meta_data( '_ct_purchase_event_id', $event_id );
	$order->save();

	// Bot-signature orders keep the stored event ID — a later verified
	// push can reuse it for dedupe — but never reach Meta: a fired
	// Purchase can't be retracted from training data.
	if ( $order->get_meta( '_ct_purchase_hold' ) ) {
		return;
	}

	if ( ! custom_theme_trk_capi_active() ) {
		return;
	}
	$user = custom_theme_trk_user_data();
	// Order-meta fallbacks — the order carries _fbp/_fbc/_fbclid captured
	// at submit; fbc can be rebuilt from fbclid when the cookie was absent.
	foreach ( array( '_fbp' => 'fbp', '_fbc' => 'fbc' ) as $meta => $k ) {
		$v = (string) $order->get_meta( $meta );
		if ( '' !== $v && empty( $user[ $k ] ) ) {
			$user[ $k ] = $v;
		}
	}
	if ( empty( $user['fbc'] ) ) {
		$fbclid = (string) $order->get_meta( '_fbclid' );
		if ( '' !== $fbclid ) {
			$user['fbc'] = 'fb.1.' . time() . '.' . $fbclid;
		}
	}
	$email = $order->get_billing_email();
	if ( '' !== $email ) {
		$user['em'] = hash( 'sha256', strtolower( trim( $email ) ) );
	}
	$phone = preg_replace( '/\D+/', '', (string) $order->get_billing_phone() );
	if ( '' !== $phone ) {
		// Meta expects international format digits — 01XXXXXXXXX → 880XXXXXXXXXX.
		if ( 0 === strpos( $phone, '880' ) ) {
			// already international
		} elseif ( 0 === strpos( $phone, '0' ) ) {
			$phone = '880' . substr( $phone, 1 );
		}
		$user['ph'] = hash( 'sha256', $phone );
	}
	// EMQ boost — name/city/state/zip/country hashed per Meta spec.
	$fn = strtolower( trim( (string) $order->get_billing_first_name() ) );
	if ( '' !== $fn ) {
		$user['fn'] = hash( 'sha256', $fn );
	}
	foreach ( array( 'ct' => 'get_billing_city', 'st' => 'get_billing_state', 'zp' => 'get_billing_postcode' ) as $k => $getter ) {
		$v = preg_replace( '/\s+/', '', strtolower( trim( (string) $order->$getter() ) ) );
		if ( '' !== $v ) {
			$user[ $k ] = hash( 'sha256', $v );
		}
	}
	$cn = strtolower( trim( (string) $order->get_billing_country() ) );
	if ( '' !== $cn ) {
		$user['country'] = hash( 'sha256', $cn );
	}
	// Stable customer ID beats the session-scoped external_id.
	$ext = '' !== $email ? strtolower( trim( $email ) ) : $phone;
	if ( '' !== $ext ) {
		$user['external_id'] = hash( 'sha256', $ext );
	}
	$ids   = array();
	$total = 0.0;
	foreach ( $order->get_items( 'line_item' ) as $item ) {
		$p = $item->get_variation_id() ? wc_get_product( $item->get_variation_id() ) : $item->get_product();
		if ( $p ) {
			$ids[] = custom_theme_trk_content_id( $p );
		}
		$total += (float) $item->get_total();
	}
	custom_theme_trk_capi_send(
		'Purchase',
		$event_id,
		array(
			'content_ids'  => array_slice( array_unique( $ids ), 0, 20 ),
			'content_type' => 'product',
			'value'        => round( (float) $order->get_total(), 2 ),
			'currency'     => (string) $order->get_currency(),
			'num_items'    => max( 1, (int) $order->get_item_count() ),
		),
		$user
	);
}

/**
 * Adapter for the classic-checkout hook (order id first arg).
 *
 * @param int      $order_id Order ID.
 * @param array    $posted   Posted checkout data (unused).
 * @param WC_Order $order    Order object.
 */
function custom_theme_trk_purchase_classic( $order_id, $posted, $order ) {
	custom_theme_trk_purchase( $order );
}
add_action( 'woocommerce_checkout_order_processed', 'custom_theme_trk_purchase_classic', 20, 3 );

add_action( 'woocommerce_store_api_checkout_order_processed', 'custom_theme_trk_purchase' );
