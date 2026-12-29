<?php
/**
 * Fake-order guard — layered anti-bot checks shared by the Quick Order
 * endpoint and the standard WooCommerce checkout.
 *
 * Layers (each independently configurable in Customize > Fake Order Guard):
 *  1. IP flood cap           — max N RAW submits per window per REMOTE_ADDR;
 *                              counts every attempt, valid or not.
 *  2. JS-presence token      — hidden ct_ts field filled by main.js; a
 *                              headless POST arrives with it empty.
 *  3. Junk patterns          — repeated-digit phones, letter-less names.
 *  4. Valid-attempt limit    — max N submits that PASS field validation;
 *                              a real buyer fixing a typo never burns it.
 *  5. Phone+product window   — same phone re-ordering the same product
 *                              within N hours is a duplicate, not a new
 *                              order (kills double-submits and lazy bots).
 *
 * None of these need a WP nonce — pages are LiteSpeed-cached, so the guard
 * deliberately stays server-side + session-free (hard invariant 7).
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visitor IP for rate limiting. REMOTE_ADDR only — X-Forwarded-For is
 * client-supplied and would let a bot rotate the header to dodge the limit.
 *
 * @return string
 */
function custom_theme_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

/**
 * Count a blocked submission — surfaced on the Order Statuses admin page.
 * Integer option, so the row never grows (bounded-size rule).
 */
function custom_theme_guard_bump_blocked() {
	update_option( 'ct_guard_blocked', (int) get_option( 'ct_guard_blocked', 0 ) + 1, false );
}

/**
 * Raw-submit flood cap — counts EVERY POST to the order endpoints,
 * including invalid ones, so a script hammering garbage is still cut
 * off at the (higher) flood max while the valid-attempt limit stays a
 * human-scale number. Same transient + window mechanics as the limit
 * below.
 *
 * @return bool True when the attempt is over the configured flood cap.
 */
function custom_theme_guard_flood_limited() {
	$ip     = custom_theme_client_ip();
	$max    = absint( get_theme_mod( 'mironebd_guard_flood_max', 20 ) );
	$window = absint( get_theme_mod( 'mironebd_guard_ip_window', 60 ) ) * MINUTE_IN_SECONDS;
	if ( '' === $ip || ! $max || ! $window ) {
		return false;
	}
	$key   = 'ct_fl_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * Current raw-submit count for this IP — read-only companion to the
 * flood cap above. The quick-order handler uses it as a purchase-hold
 * signal: a burst high enough to flag never belongs to a browsing
 * human, but must not consume the counter itself.
 *
 * @return int Raw submits seen in the current window.
 */
function custom_theme_guard_flood_count() {
	$ip = custom_theme_client_ip();
	if ( '' === $ip ) {
		return 0;
	}
	return (int) get_transient( 'ct_fl_' . md5( $ip ) );
}

/**
 * Valid-attempt IP limit. Callers invoke this only AFTER field
 * validation has passed, so a real buyer retrying a rejected form
 * never burns the counter — only order-shaped submits count.
 * Transient keyed by hashed IP; LiteSpeed-cache safe because it runs
 * inside uncached POST handling.
 *
 * @return bool True when the attempt is over the configured limit.
 */
function custom_theme_guard_rate_limited() {
	$ip     = custom_theme_client_ip();
	$max    = absint( get_theme_mod( 'mironebd_guard_ip_max', 5 ) );
	$window = absint( get_theme_mod( 'mironebd_guard_ip_window', 60 ) ) * MINUTE_IN_SECONDS;
	if ( '' === $ip || ! $max || ! $window ) {
		return false;
	}
	$key   = 'ct_rl_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * Cross-IP product burst flag — counts VALID submits for one product
 * across ALL visitors in a short window. The per-IP caps above are
 * structurally blind to a distributed burst (rotating residential IPs
 * submitting once each); this transient is keyed by product, so N fresh
 * IPs ordering the same item inside the window still trip it.
 *
 * Call only after field validation passed (the QO holds block, order
 * creation) — invalid retries must not inflate the counter. Returns a
 * FLAG, not a block: boosted-post traffic produces real order bursts
 * too, so callers stamp _ct_purchase_hold and let a human verify.
 *
 * @param int $pid Product ID (parent for variations).
 * @return bool True when this submit lands at/over the burst threshold.
 */
function custom_theme_guard_burst_check( $pid ) {
	$max    = absint( get_theme_mod( 'mironebd_guard_burst_max', 12 ) );
	$window = absint( get_theme_mod( 'mironebd_guard_burst_win', 10 ) ) * MINUTE_IN_SECONDS;
	if ( ! $pid || ! $max || ! $window ) {
		return false;
	}
	$key   = 'ct_bp_' . (int) $pid;
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true; // Burst already established — flag without growing the counter.
	}
	set_transient( $key, $count + 1, $window );
	return ( $count + 1 ) >= $max;
}

/**
 * JS-presence token — main.js writes the unix timestamp (seconds) into
 * every ct_ts hidden field at page load, so a real browser always sends a
 * plausible recent value. A curl/python spam tool copying the cached form
 * sends it empty. Forgeable by a motivated bot — it is a filter for the
 * common headless POST, not a proof of humanity.
 *
 * @return bool True when the check passes or is disabled.
 */
function custom_theme_guard_js_token_ok() {
	if ( ! get_theme_mod( 'mironebd_guard_jstoken', true ) ) {
		return true;
	}
	$ts = isset( $_POST['ct_ts'] ) ? absint( $_POST['ct_ts'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	// Written at page load: must be a sane timestamp — not zero, not in the
	// future, not older than a day (covers the slowest real visitor).
	return $ts > 0 && $ts <= time() + 300 && $ts >= time() - DAY_IN_SECONDS;
}

/**
 * Obvious junk input — repeated-digit phones (01777777777) and names with
 * no letters at all. \p{L} is Unicode-aware, so Bangla names pass.
 *
 * @param string $name  Customer name.
 * @param string $phone Customer phone.
 * @return bool
 */
function custom_theme_guard_junk( $name, $phone ) {
	if ( '' !== $phone && preg_match( '/(\d)\1{6,}/', $phone ) ) {
		return true;
	}
	if ( '' !== $name && ! preg_match( '/\p{L}/u', $name ) ) {
		return true;
	}
	return false;
}

/**
 * Find a recent active order for the same phone containing one of the
 * given products — the "already ordered" signature of a double-submit or
 * a bot re-firing the same payload. wc_get_orders maps billing_phone on
 * both HPOS and the legacy posts table, so no storage branching needed.
 *
 * @param string $phone       Billing phone to match.
 * @param array  $product_ids Product/variation ids the new order contains.
 * @return WC_Order|false The matching order, or false.
 */
function custom_theme_guard_recent_order( $phone, $product_ids ) {
	$hours = absint( get_theme_mod( 'mironebd_guard_phone_hours', 6 ) );
	if ( ! $hours || '' === $phone || empty( $product_ids ) || ! function_exists( 'wc_get_orders' ) ) {
		return false;
	}
	$cutoff = time() - $hours * HOUR_IN_SECONDS;
	$orders = wc_get_orders(
		array(
			'billing_phone' => $phone,
			'limit'         => 5,
			'orderby'       => 'date',
			'order'         => 'DESC',
		)
	);
	$skip = array( 'cancelled', 'failed', 'trash', 'checkout-draft', 'auto-draft' );
	foreach ( $orders as $order ) {
		$created = $order->get_date_created();
		if ( ! $created || $created->getTimestamp() < $cutoff ) {
			break; // DESC order — everything after is older still.
		}
		if ( in_array( $order->get_status(), $skip, true ) ) {
			continue; // A cancelled/failed attempt must not block a real re-order.
		}
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$ids = array( (int) $item->get_product_id(), (int) $item->get_variation_id() );
			if ( array_intersect( $ids, array_map( 'absint', $product_ids ) ) ) {
				return $order;
			}
		}
	}
	return false;
}

/**
 * Throttle message shared by the flood cap and the valid-attempt limit —
 * a throttled real buyer gets a human route out, a bot learns nothing
 * about which layer caught it.
 *
 * @return string
 */
function custom_theme_guard_busy_message() {
	$busy = __( 'Too many order attempts — please wait a few minutes and try again.', 'custom-theme' );
	$ph   = trim( (string) get_theme_mod( 'mironebd_phone_1', '' ) );
	if ( '' !== $ph ) {
		$busy .= ' ' . sprintf(
			/* translators: %s: store phone number */
			__( 'Or call %s to order by phone.', 'custom-theme' ),
			$ph
		);
	}
	return $busy;
}

/**
 * Checkout-side guard — runs at woocommerce_checkout_process alongside the
 * BD phone check. Every failure becomes a wc_add_notice('error'), which
 * stops order creation. Messages stay vague on purpose: a bot should not
 * learn which layer caught it, while a real buyer still gets a retry path.
 */
function custom_theme_guard_checkout_validate() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	if ( custom_theme_guard_flood_limited() ) {
		custom_theme_guard_bump_blocked();
		wc_add_notice( custom_theme_guard_busy_message(), 'error' );
		return;
	}
	if ( ! custom_theme_guard_js_token_ok() ) {
		custom_theme_guard_bump_blocked();
		wc_add_notice( __( 'Please reload this page and try again.', 'custom-theme' ), 'error' );
		return;
	}
	$phone = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$name  = trim(
		( isset( $_POST['billing_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) : '' ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		. ' ' .
		( isset( $_POST['billing_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) : '' ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
	);
	if ( custom_theme_guard_junk( $name, $phone ) ) {
		custom_theme_guard_bump_blocked();
		wc_add_notice( __( 'Please check your name and mobile number, then try again.', 'custom-theme' ), 'error' );
		return;
	}
	$ids = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( ! empty( $item['product_id'] ) ) {
			$ids[] = (int) $item['product_id'];
		}
		if ( ! empty( $item['variation_id'] ) ) {
			$ids[] = (int) $item['variation_id'];
		}
	}
	if ( $ids && custom_theme_guard_recent_order( $phone, array_slice( array_unique( $ids ), 0, 10 ) ) ) {
		wc_add_notice( __( 'An order with this phone number and product was already placed recently — our team will call you to confirm it.', 'custom-theme' ), 'error' );
	}
}
add_action( 'woocommerce_checkout_process', 'custom_theme_guard_checkout_validate', 5 );

/**
 * Valid-attempt limit for the classic checkout — hooked after WC's own
 * field validation so a rejected form (missing field, bad phone) never
 * burns the counter. Errors land back in $errors → checkout notice.
 *
 * @param array    $data   Posted checkout data.
 * @param WP_Error $errors Validation errors collected so far.
 */
function custom_theme_guard_checkout_rate_limit( $data, $errors ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	if ( $errors->has_errors() ) {
		return; // Field validation already failed — not a real attempt.
	}
	if ( custom_theme_guard_rate_limited() ) {
		custom_theme_guard_bump_blocked();
		$errors->add( 'rate_limit', custom_theme_guard_busy_message() );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'custom_theme_guard_checkout_rate_limit', 10, 2 );

/**
 * Hidden ct_ts field inside the checkout form — main.js fills it at page
 * load. Sits beside the attribution hidden inputs.
 */
function custom_theme_guard_checkout_field() {
	echo '<input type="hidden" name="ct_ts" class="ct-ts" value="">';
	echo '<input type="hidden" name="ct_lead_id" class="ct-lead-id" value="">';
}
add_action( 'woocommerce_checkout_after_customer_details', 'custom_theme_guard_checkout_field' );

/**
 * Checkout-side burst flag — runs while the order is being built, after
 * every validation layer passed, so it counts only order-shaped submits
 * (same semantics as the QO holds block). Flagging stamps the same
 * _ct_purchase_hold meta the QO handler uses: the order is still created
 * for merchant review, but custom_theme_trk_purchase withholds the CAPI
 * event and the thankyou pixel stays silent — Meta never sees the burst.
 * Classic + Store API hooks both covered; neither blocks the buyer.
 *
 * @param WC_Order $order Order being created.
 */
function custom_theme_guard_checkout_burst_flag( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$pids = array();
	foreach ( $order->get_items( 'line_item' ) as $item ) {
		if ( $item->get_product_id() ) {
			$pids[] = (int) $item->get_product_id();
		}
	}
	foreach ( array_unique( $pids ) as $pid ) {
		if ( custom_theme_guard_burst_check( $pid ) ) {
			$order->update_meta_data( '_ct_purchase_hold', 'burst_pid' );
			$order->add_order_note( 'Purchase event held — suspected bot (burst_pid).' );
			return;
		}
	}
}
add_action( 'woocommerce_checkout_create_order', 'custom_theme_guard_checkout_burst_flag' );
add_action( 'woocommerce_store_api_checkout_update_order_meta', 'custom_theme_guard_checkout_burst_flag' );

/**
 * Blocked-attempt counter line on the Order Statuses page footer.
 *
 * @return int
 */
function custom_theme_guard_blocked_count() {
	return (int) get_option( 'ct_guard_blocked', 0 );
}
