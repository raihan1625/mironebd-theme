<?php
/**
 * Spin Wheel — lucky-offer wheel for the storefront.
 *
 * A floating launcher opens a modal wheel; the visitor spins once and
 * wins a one-time WooCommerce coupon. The RESULT IS DECIDED SERVER-SIDE
 * (weighted pick over the configured prize pool) — the browser only
 * animates to the returned segment, so devtools cannot force a jackpot.
 *
 * Prize pools are tier-aware: prizes marked `low`/`high` only appear
 * when the context price crosses `mironebd_wheel_tier_threshold` — a
 * ৳500 product never offers a ৳2000-gift slice, and a ৳3000 product
 * never insults the buyer with a ৳30 coupon.
 *
 * LiteSpeed-safe: the footer shell is identical for every visitor;
 * slices, results and coupon codes all travel over uncached admin-ajax.
 * Public endpoints carry no WP nonce (invariant 7) — honeypot + the
 * shared JS token + IP/lead transient locks gate abuse instead.
 *
 * Coupons work on BOTH order paths: hidden qo_coupon field in the
 * Quick Order form (applied onto the created order), and
 * ?ct_spin_apply=CODE for the classic checkout.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the wheel feature is enabled.
 *
 * @return bool
 */
function custom_theme_wheel_enabled() {
	return class_exists( 'WooCommerce' ) && get_theme_mod( 'mironebd_wheel_enabled', false );
}

/*
|----------------------------------------------------------------------
| Prize configuration — cf_wheel_prizes theme_mod
|----------------------------------------------------------------------
|
| Line format: slug | Label | type | value | weight | color | tier | min_spend | text_color | active | cap | expiry_h
|  - type:      percent | fixed | free_ship | gift | none
|  - value:    percent amount / fixed ৳ / gift product id / unused
|  - weight:   relative probability (integer)
|  - tier:     all | low | high  (vs mironebd_wheel_tier_threshold)
|  - min_spend (optional): minimum order subtotal for the coupon
|  - text_color (optional): slice label color, default #ffffff
|  - active (optional):    1/0 — 0 pauses the prize without deleting it
|  - cap (optional):       max times this prize may be minted, 0 = unlimited
|  - expiry_h (optional):  coupon expiry hours for this prize, 0 = global
*/

/**
 * Default prize set — used when the Customizer textarea is empty.
 * Eight all-tier slices, every one winnable — a "nothing" result is a
 * bad first impression, so the smallest win is ৳10 off.
 *
 * @return string
 */
function custom_theme_wheel_default_prizes() {
	return "flat10 | ৳10 OFF | fixed | 10 | 24 | #9e9e9e | all | 0\n"
		. "flat20 | ৳20 OFF | fixed | 20 | 22 | #16a085 | all | 0\n"
		. "flat30 | ৳30 OFF | fixed | 30 | 20 | #e67e22 | all | 0\n"
		. "flat50 | ৳50 OFF | fixed | 50 | 16 | #ff9b05 | all | 500\n"
		. "pct5 | 5% OFF | percent | 5 | 16 | #3498db | all | 0\n"
		. "pct10 | 10% OFF | percent | 10 | 10 | #1a1a1a | all | 1500\n"
		. "flat100 | ৳100 OFF | fixed | 100 | 6 | #8e44ad | all | 2000\n"
		. "freeship | Free Delivery | free_ship | 0 | 14 | #2ecc71 | all | 0";
}

/**
 * Parse the configured prize list — slug => config.
 *
 * @return array
 */
function ct_wheel_prizes() {
	$raw = (string) get_theme_mod( 'cf_wheel_prizes', '' );
	if ( '' === trim( $raw ) ) {
		$raw = custom_theme_wheel_default_prizes();
	}
	$types = array( 'percent', 'fixed', 'free_ship', 'gift', 'none' );
	$tiers = array( 'all', 'low', 'high' );
	$out   = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
			continue;
		}
		$slug = sanitize_title( $parts[0] );
		if ( '' === $slug || strlen( $slug ) > 30 ) {
			continue;
		}
		$type = isset( $parts[2] ) && in_array( $parts[2], $types, true ) ? $parts[2] : 'none';
		$tier = isset( $parts[6] ) && in_array( $parts[6], $tiers, true ) ? $parts[6] : 'all';
		$color = isset( $parts[5] ) ? sanitize_hex_color( $parts[5] ) : '';
		$tcolor = isset( $parts[8] ) ? sanitize_hex_color( $parts[8] ) : '';
		$out[ $slug ] = array(
			'label'     => sanitize_text_field( $parts[1] ),
			'type'      => $type,
			'value'     => isset( $parts[3] ) ? absint( $parts[3] ) : 0,
			'weight'    => isset( $parts[4] ) ? max( 0, absint( $parts[4] ) ) : 10,
			'color'     => $color ? $color : '#333333',
			'tier'      => $tier,
			'min_spend' => isset( $parts[7] ) ? absint( $parts[7] ) : 0,
			'tcolor'    => $tcolor ? $tcolor : '#ffffff',
			'active'    => isset( $parts[9] ) ? (bool) absint( $parts[9] ) : true,
			'cap'       => isset( $parts[10] ) ? absint( $parts[10] ) : 0,
			'expiry_h'  => isset( $parts[11] ) ? absint( $parts[11] ) : 0,
		);
	}
	return $out;
}

/**
 * Context tier — the price context the wheel is shown in.
 * Product page → that product's display price; else cart subtotal when
 * the visitor has one; else 'all' (both pools eligible).
 *
 * @param int $product_id Product id when on a product page (0 elsewhere).
 * @return string 'low'|'high'|'all'
 */
function ct_wheel_context_tier( $product_id = 0 ) {
	$threshold = (float) absint( get_theme_mod( 'mironebd_wheel_tier_threshold', 1500 ) );
	$price     = 0;
	if ( $product_id && function_exists( 'wc_get_product' ) ) {
		$p = wc_get_product( $product_id );
		if ( $p ) {
			$price = (float) $p->get_price();
		}
	} elseif ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) {
		$price = (float) WC()->cart->get_cart_contents_total();
	}
	if ( ! $price ) {
		return 'all';
	}
	return $price >= $threshold ? 'high' : 'low';
}

/**
 * Prizes eligible in the current context, config order preserved.
 * Inactive rows, win-capped slugs and merchant-disabled types are all
 * filtered here so the wheel display and the pick share one pool.
 *
 * @param string $tier 'low'|'high'|'all'.
 * @return array slug => prize
 */
function ct_wheel_pool( $tier ) {
	$stats      = (array) get_option( 'ct_sw_stats', array( 'spins' => 0, 'wins' => array() ) );
	$wins       = isset( $stats['wins'] ) ? (array) $stats['wins'] : array();
	$allow_lose = (bool) get_theme_mod( 'mironebd_wheel_lose_enabled', false );
	$allow_gift = (bool) get_theme_mod( 'mironebd_wheel_gift_enabled', true );
	$pool       = array();
	foreach ( ct_wheel_prizes() as $slug => $p ) {
		if ( ! $p['active'] ) {
			continue;
		}
		if ( 'none' === $p['type'] && ! $allow_lose ) {
			continue;
		}
		if ( 'gift' === $p['type'] && ! $allow_gift ) {
			continue;
		}
		if ( $p['cap'] > 0 && isset( $wins[ $slug ] ) && (int) $wins[ $slug ] >= $p['cap'] ) {
			continue;
		}
		if ( 'all' === $p['tier'] || 'all' === $tier || $p['tier'] === $tier ) {
			$pool[ $slug ] = $p;
		}
	}
	return $pool;
}

/**
 * Weighted random pick over a prize pool.
 *
 * @param array $pool slug => prize
 * @return string Winning slug.
 */
function ct_wheel_weighted_pick( $pool ) {
	$total = array_sum( wp_list_pluck( $pool, 'weight' ) );
	if ( $total <= 0 ) {
		return (string) array_key_first( $pool );
	}
	$roll = wp_rand( 1, $total );
	foreach ( $pool as $slug => $p ) {
		$roll -= $p['weight'];
		if ( $roll <= 0 ) {
			return $slug;
		}
	}
	return (string) array_key_first( $pool );
}

/*
|----------------------------------------------------------------------
| Coupon minting
|----------------------------------------------------------------------
*/

/**
 * Mint the one-time coupon a win produces.
 *
 * @param string $slug  Prize slug.
 * @param array  $prize Prize config row.
 * @param string $phone Buyer phone (may be empty).
 * @param string $lead  Lead id (may be empty).
 * @return string Coupon code, or '' on failure.
 */
function ct_wheel_mint_coupon( $slug, $prize, $phone = '', $lead = '' ) {
	// Token prizes (free delivery / gift) ride a zero-amount fixed_cart
	// coupon whose meta carries the reward — the theme's own apply path
	// interprets it at order time.
	$type = in_array( $prize['type'], array( 'percent', 'fixed' ), true ) ? $prize['type'] : 'token';
	if ( 'token' !== $type ) {
		$discount_type = 'percent' === $type ? 'percent' : 'fixed_cart';
	} else {
		$discount_type = 'fixed_cart';
	}

	$code = '';
	for ( $i = 0; $i < 8; $i++ ) {
		$try = 'SW-' . strtoupper( wp_generate_password( 8, false, false ) );
		if ( ! wc_get_coupon_id_by_code( $try ) ) {
			$code = $try;
			break;
		}
	}
	if ( '' === $code ) {
		return '';
	}

	$coupon = new WC_Coupon( $code );
	$coupon->set_discount_type( $discount_type );
	$coupon->set_amount( 'token' === $type ? 0 : $prize['value'] );
	$coupon->set_usage_limit( 1 );
	$coupon->set_usage_limit_per_user( 1 );
	$coupon->set_individual_use( true );
	$hours = ! empty( $prize['expiry_h'] )
		? max( 1, absint( $prize['expiry_h'] ) )
		: max( 1, absint( get_theme_mod( 'mironebd_wheel_expiry_hours', 72 ) ) );
	$coupon->set_date_expires( time() + $hours * HOUR_IN_SECONDS );
	if ( ! empty( $prize['min_spend'] ) ) {
		$coupon->set_minimum_amount( (string) $prize['min_spend'] );
	}
	$coupon->update_meta_data( '_ct_sw_prize', $slug );
	$coupon->update_meta_data( '_ct_sw_type', $prize['type'] );
	if ( 'gift' === $prize['type'] ) {
		$coupon->update_meta_data( '_ct_sw_gift', absint( $prize['value'] ) );
	}
	if ( '' !== $phone ) {
		$coupon->update_meta_data( '_ct_sw_phone', $phone );
	}
	if ( '' !== $lead ) {
		$coupon->update_meta_data( '_ct_sw_lead', $lead );
	}
	$coupon->save();
	return $code;
}

/*
|----------------------------------------------------------------------
| Stats — bounded option, one counter per slug
|----------------------------------------------------------------------
*/

/**
 * Bump a wheel stat counter.
 *
 * @param string $key 'spins' or 'wins'
 * @param string $slug Prize slug (wins only).
 */
function ct_wheel_stat_bump( $key, $slug = '' ) {
	$stats = (array) get_option( 'ct_sw_stats', array( 'spins' => 0, 'wins' => array() ) );
	if ( in_array( $key, array( 'spins', 'opens', 'closes', 'reminds', 'redeems' ), true ) ) {
		$stats[ $key ] = isset( $stats[ $key ] ) ? (int) $stats[ $key ] + 1 : 1;
	} elseif ( 'wins' === $key && '' !== $slug ) {
		$stats['wins'][ $slug ] = isset( $stats['wins'][ $slug ] ) ? (int) $stats['wins'][ $slug ] + 1 : 1;
	}
	update_option( 'ct_sw_stats', $stats, false );
}

/*
|----------------------------------------------------------------------
| Abuse gates — same family as order-guard.php, no WP nonce
|----------------------------------------------------------------------
*/

/**
 * IP spin cap — counts every spin attempt inside the window.
 *
 * @return bool True when over the cap.
 */
function ct_wheel_rate_limited() {
	$ip  = function_exists( 'custom_theme_client_ip' ) ? custom_theme_client_ip() : '';
	$max = absint( get_theme_mod( 'mironebd_wheel_spin_max', 5 ) );
	if ( '' === $ip || ! $max ) {
		return false;
	}
	$key   = 'ct_sw_rl_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, DAY_IN_SECONDS );
	return false;
}

/**
 * One-spin lock — phone wins over lead id as the lock key (a shared
 * device can't farm codes across browsers the way a lead id can).
 *
 * @param string $phone Buyer phone.
 * @param string $lead  Lead id.
 * @return string Lock key ('' when neither identity exists).
 */
function ct_wheel_lock_key( $phone, $lead ) {
	if ( '' !== $phone ) {
		return 'ct_sw_done_' . md5( 'p' . $phone );
	}
	if ( '' !== $lead ) {
		return 'ct_sw_done_' . md5( 'l' . $lead );
	}
	return '';
}

/**
 * Reminder + shared CTA strings — sent with BOTH ct_wheel_init (wheel
 * pages) and ct_wheel_status (reminder card on other pages), so the
 * card never needs a second config request.
 *
 * @return array
 */
function ct_wheel_remind_settings() {
	return array(
		'remindOn'    => (bool) get_theme_mod( 'mironebd_wheel_remind_enabled', true ),
		'remindDelay' => absint( get_theme_mod( 'mironebd_wheel_remind_delay', 8 ) ),
		'remindSnz'   => absint( get_theme_mod( 'mironebd_wheel_remind_snooze', 24 ) ),
		'remTitle'    => get_theme_mod( 'mironebd_wheel_remind_title', __( 'Your offer is still active!', 'custom-theme' ) ),
		'remSub'      => get_theme_mod( 'mironebd_wheel_remind_sub', __( 'You won this earlier — it is still yours to use.', 'custom-theme' ) ),
		'remUse'      => get_theme_mod( 'mironebd_wheel_remind_use_text', __( 'Use in Quick Order', 'custom-theme' ) ),
		'remApply'    => get_theme_mod( 'mironebd_wheel_remind_apply_text', __( 'Apply at Checkout', 'custom-theme' ) ),
		'remCopy'     => get_theme_mod( 'mironebd_wheel_remind_copy', __( 'Copy', 'custom-theme' ) ),
		'remCopied'   => get_theme_mod( 'mironebd_wheel_copied_text', __( 'Copied!', 'custom-theme' ) ),
		'remDismiss'  => get_theme_mod( 'mironebd_wheel_remind_dismiss', __( 'Later', 'custom-theme' ) ),
		'remValid'    => get_theme_mod( 'mironebd_wheel_remind_validity', __( 'Valid for', 'custom-theme' ) ),
		'limitText'   => get_theme_mod( 'mironebd_wheel_limit_text', '' ),
		'qoText'      => get_theme_mod( 'mironebd_wheel_qo_text', __( 'Use in Quick Order', 'custom-theme' ) ),
		'applyText'   => get_theme_mod( 'mironebd_wheel_apply_text', __( 'Apply at Checkout', 'custom-theme' ) ),
	);
}

/*
|----------------------------------------------------------------------
| AJAX endpoints
|----------------------------------------------------------------------
*/

/**
 * Init — return the eligible slices + display settings for this context.
 * admin-ajax is never page-cached, so the per-context pool is always
 * fresh even though the footer shell is LiteSpeed-cached HTML.
 */
function custom_theme_wheel_init() {
	if ( ! custom_theme_wheel_enabled() ) {
		wp_send_json_error( 'off' );
	}
	$pid   = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
	$tier  = ct_wheel_context_tier( $pid );
	$pool  = ct_wheel_pool( $tier );
	if ( ! $pool ) {
		wp_send_json_error( 'empty' );
	}
	$slices = array();
	foreach ( $pool as $slug => $p ) {
		$slices[] = array( 'slug' => $slug, 'label' => $p['label'], 'color' => $p['color'], 'tcolor' => $p['tcolor'] );
	}
	wp_send_json_success(
		array(
			'slices' => $slices,
			'set'    => array(
				'phoneGate' => (bool) get_theme_mod( 'mironebd_wheel_phone_gate', true ),
				'title'     => get_theme_mod( 'mironebd_wheel_title', __( 'Spin & Win!', 'custom-theme' ) ),
				'subtitle'  => get_theme_mod( 'mironebd_wheel_subtitle', __( 'Try your luck — win an instant offer', 'custom-theme' ) ),
				'spinText'  => get_theme_mod( 'mironebd_wheel_spin_text', __( 'SPIN', 'custom-theme' ) ),
				'phonePh'   => get_theme_mod( 'mironebd_wheel_phone_ph', __( 'Mobile number (01XXXXXXXXX)', 'custom-theme' ) ),
				'winTitle'  => get_theme_mod( 'mironebd_wheel_win_title', __( 'Congratulations!', 'custom-theme' ) ),
				'loseTitle' => get_theme_mod( 'mironebd_wheel_lose_title', __( 'No luck this time', 'custom-theme' ) ),
				'loseText'  => get_theme_mod( 'mironebd_wheel_lose_text', __( 'Try again after a few days.', 'custom-theme' ) ),
				'copyText'  => get_theme_mod( 'mironebd_wheel_copy_text', __( 'Copy', 'custom-theme' ) ),
				'copiedText' => get_theme_mod( 'mironebd_wheel_copied_text', __( 'Copied!', 'custom-theme' ) ),
				'applyText' => get_theme_mod( 'mironebd_wheel_apply_text', __( 'Apply at Checkout', 'custom-theme' ) ),
				'qoText'    => get_theme_mod( 'mironebd_wheel_qo_text', __( 'Use in Quick Order', 'custom-theme' ) ),
				'expiryPre' => get_theme_mod( 'mironebd_wheel_expiry_pre', __( 'Valid for', 'custom-theme' ) ),
				'expiryHrs' => absint( get_theme_mod( 'mironebd_wheel_expiry_hours', 72 ) ),
				'spunText'  => get_theme_mod( 'mironebd_wheel_spun_text', __( 'You have already played — check your coupon below or come back later.', 'custom-theme' ) ),
				'errorText' => get_theme_mod( 'mironebd_wheel_error', __( 'Something went wrong — please reload and try again.', 'custom-theme' ) ),
				'busyText'  => get_theme_mod( 'mironebd_wheel_busy_text', __( 'Too many attempts from this network — please try again later.', 'custom-theme' ) ),
				'phoneErr'  => get_theme_mod( 'mironebd_wheel_phone_err', __( 'Please enter a valid 11-digit mobile number.', 'custom-theme' ) ),
				'pid'       => $pid,
				'tier'      => $tier,
				'trigger'   => get_theme_mod( 'mironebd_wheel_trigger', 'delay' ),
				'delay'     => absint( get_theme_mod( 'mironebd_wheel_delay', 4 ) ),
				'closePolicy' => in_array( get_theme_mod( 'mironebd_wheel_close_policy', 'session' ), array( 'session', 'nudge' ), true )
					? get_theme_mod( 'mironebd_wheel_close_policy', 'session' )
					: 'session',
				'confetti'  => (bool) get_theme_mod( 'mironebd_wheel_confetti', true ),
				'limitText' => get_theme_mod( 'mironebd_wheel_limit_text', '' ),
				// Launcher hint bubble — smart-timed nudge text.
				'hintOn'    => (bool) get_theme_mod( 'mironebd_wheel_hint', true ),
				'hintText'  => get_theme_mod( 'mironebd_wheel_hint_text', __( 'Spin to win a gift!', 'custom-theme' ) ),
				'hintRText' => get_theme_mod( 'mironebd_wheel_hint_rtext', __( 'Your offer is still active!', 'custom-theme' ) ),
				'hintDelay' => absint( get_theme_mod( 'mironebd_wheel_hint_delay', 3 ) ),
				'hintSecs'  => absint( get_theme_mod( 'mironebd_wheel_hint_secs', 6 ) ),
				'hintTimes' => absint( get_theme_mod( 'mironebd_wheel_hint_times', 2 ) ),
				// Returning-winner reminder strings (shared with ct_wheel_status).
				'rem'       => ct_wheel_remind_settings(),
			),
		)
	);
}
add_action( 'wp_ajax_ct_wheel_init', 'custom_theme_wheel_init' );
add_action( 'wp_ajax_nopriv_ct_wheel_init', 'custom_theme_wheel_init' );

/**
 * Spin — server picks the winner, mints the coupon, returns the segment
 * index the wheel should land on.
 */
function custom_theme_wheel_spin() {
	if ( ! custom_theme_wheel_enabled() ) {
		wp_send_json_error( 'off' );
	}

	// Honeypot — a real browser never fills it.
	if ( ! empty( $_POST['sw_website'] ) ) {
		wp_send_json_error( 'hp' );
	}
	// JS-presence token shared with the order endpoints.
	if ( function_exists( 'custom_theme_guard_js_token_ok' ) && ! custom_theme_guard_js_token_ok() ) {
		wp_send_json_error( 'reload' );
	}
	if ( ct_wheel_rate_limited() ) {
		wp_send_json_error( 'busy' );
	}

	$pid   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$lead  = isset( $_POST['lead_id'] ) ? sanitize_key( wp_unslash( $_POST['lead_id'] ) ) : '';
	$phone = isset( $_POST['phone'] ) ? preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['phone'] ) ) : '';
	if ( function_exists( 'custom_theme_courier_normalize_phone' ) && '' !== $phone ) {
		$phone = custom_theme_courier_normalize_phone( $phone );
	}
	$gate = (bool) get_theme_mod( 'mironebd_wheel_phone_gate', true );
	if ( $gate && ! preg_match( '/^01[3-9][0-9]{8}$/', $phone ) ) {
		wp_send_json_error( 'phone' );
	}
	if ( ! $gate ) {
		$phone = preg_match( '/^01[3-9][0-9]{8}$/', $phone ) ? $phone : '';
	}

	// One-spin lock — checked BEFORE the pick so a replayed POST can never
	// mint a second coupon.
	$lock = ct_wheel_lock_key( $phone, $lead );
	if ( '' !== $lock && get_transient( $lock ) ) {
		wp_send_json_error( 'spun' );
	}

	$tier = ct_wheel_context_tier( $pid );
	$pool = ct_wheel_pool( $tier );
	if ( ! $pool ) {
		wp_send_json_error( 'empty' );
	}

	$slug  = ct_wheel_weighted_pick( $pool );
	$prize = $pool[ $slug ];
	$segs  = array_keys( $pool );
	$seg   = (int) array_search( $slug, $segs, true );

	ct_wheel_stat_bump( 'spins' );
	if ( '' !== $lock ) {
		$mins = absint( get_theme_mod( 'mironebd_wheel_respin_minutes', 0 ) );
		$ttl  = $mins > 0
			? $mins * MINUTE_IN_SECONDS
			: max( 1, absint( get_theme_mod( 'mironebd_wheel_respin_days', 7 ) ) ) * DAY_IN_SECONDS;
		set_transient( $lock, 1, $ttl );
	}

	if ( 'none' === $prize['type'] ) {
		wp_send_json_success( array( 'result' => 'none', 'seg' => $seg, 'slug' => $slug ) );
	}

	// Gift prizes require the product to still exist and be purchasable —
	// a deleted product silently demotes the slice to a "try again".
	$win_type = $prize['type'];
	if ( 'gift' === $win_type ) {
		$gift = wc_get_product( absint( $prize['value'] ) );
		if ( ! $gift || ! $gift->is_purchasable() || ! $gift->is_in_stock() ) {
			$win_type = 'none';
		}
	}
	if ( 'none' === $win_type ) {
		wp_send_json_success( array( 'result' => 'none', 'seg' => $seg, 'slug' => $slug ) );
	}

	$code = ct_wheel_mint_coupon( $slug, $prize, $phone, $lead );
	if ( '' === $code ) {
		wp_send_json_error( 'mint' );
	}
	ct_wheel_stat_bump( 'wins', $slug );

	// Apply URL — coupon + context product id ride along; whether the
	// product actually lands in the cart is decided server-side by
	// custom_theme_wheel_apply_url (smart/always/never mode), so a
	// winner who wants a DIFFERENT product is never force-fed this one.
	$apply_args = array( 'ct_spin_apply' => $code, 'ct_sw_pid' => $pid );
	$apply_url  = function_exists( 'wc_get_checkout_url' )
		? add_query_arg( $apply_args, wc_get_checkout_url() )
		: '';

	wp_send_json_success(
		array(
			'result'    => 'win',
			'seg'       => $seg,
			'slug'      => $slug,
			'label'     => $prize['label'],
			'code'      => $code,
			'apply_url' => esc_url_raw( $apply_url ),
		)
	);
}
add_action( 'wp_ajax_ct_wheel_spin', 'custom_theme_wheel_spin' );
add_action( 'wp_ajax_nopriv_ct_wheel_spin', 'custom_theme_wheel_spin' );

/**
 * Status check for the reminder popup — a returning visitor's browser
 * asks whether its stored coupon is still alive (unused + unexpired).
 * Fires only when localStorage already holds a code, so normal visitors
 * never cost this request. Possession of the code is the auth — the
 * endpoint reveals nothing beyond what the code owner already has.
 */
function custom_theme_wheel_status() {
	if ( ! custom_theme_wheel_enabled() ) {
		wp_send_json_error( 'off' );
	}
	$code   = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
	$coupon = '' !== $code ? ct_wheel_coupon( $code ) : null;
	// "Alive" = exists + not fully used + unexpired. Min-spend and phone
	// binding are order-time checks — the coupon still belongs to the
	// visitor even when this order might not qualify for it.
	$limit  = $coupon ? (int) $coupon->get_usage_limit() : 0;
	$used   = $coupon ? (int) $coupon->get_usage_count() : 0;
	$exp    = $coupon ? $coupon->get_date_expires() : null;
	if ( ! $coupon
		|| ( $limit && $used >= $limit )
		|| ( $exp && $exp->getTimestamp() < time() ) ) {
		wp_send_json_success( array( 'live' => false ) );
	}
	$slug    = (string) $coupon->get_meta( '_ct_sw_prize' );
	$prizes  = ct_wheel_prizes();
	$label   = isset( $prizes[ $slug ] ) ? $prizes[ $slug ]['label'] : $code;
	$exp_hrs = $exp ? max( 1, (int) round( ( $exp->getTimestamp() - time() ) / HOUR_IN_SECONDS ) ) : absint( get_theme_mod( 'mironebd_wheel_expiry_hours', 72 ) );
	$apply_url = function_exists( 'wc_get_checkout_url' )
		? add_query_arg( array( 'ct_spin_apply' => $coupon->get_code() ), wc_get_checkout_url() )
		: '';
	wp_send_json_success(
		array(
			'live'      => true,
			'code'      => $coupon->get_code(),
			'label'     => $label,
			'exp_hrs'   => $exp_hrs,
			'apply_url' => esc_url_raw( $apply_url ),
			'rem'       => ct_wheel_remind_settings(),
		)
	);
}
add_action( 'wp_ajax_ct_wheel_status', 'custom_theme_wheel_status' );
add_action( 'wp_ajax_nopriv_ct_wheel_status', 'custom_theme_wheel_status' );

/**
 * Funnel pings — fire-and-forget counters for the admin stats line.
 * Stats-only: a forged ping inflates a number, never mints anything.
 * Same public-endpoint family as the spin: honeypot + JS token + a
 * per-IP throttle (its own budget — it must not eat the spin limit).
 */
function custom_theme_wheel_event() {
	if ( ! custom_theme_wheel_enabled() ) {
		wp_send_json_error( 'off' );
	}
	if ( ! empty( $_POST['sw_website'] ) ) {
		wp_send_json_error( 'hp' );
	}
	if ( function_exists( 'custom_theme_guard_js_token_ok' ) && ! custom_theme_guard_js_token_ok() ) {
		wp_send_json_error( 'reload' );
	}
	$ev = isset( $_POST['ev'] ) ? sanitize_key( wp_unslash( $_POST['ev'] ) ) : '';
	if ( ! in_array( $ev, array( 'open', 'close', 'remind' ), true ) ) {
		wp_send_json_error( 'ev' );
	}
	$ip = function_exists( 'custom_theme_client_ip' ) ? custom_theme_client_ip() : '';
	if ( '' !== $ip ) {
		$tk = 'ct_sw_ev_' . md5( $ip );
		$tn = (int) get_transient( $tk );
		if ( $tn >= 100 ) {
			wp_send_json_error( 'busy' );
		}
		set_transient( $tk, $tn + 1, HOUR_IN_SECONDS );
	}
	ct_wheel_stat_bump( 'open' === $ev ? 'opens' : ( 'close' === $ev ? 'closes' : 'reminds' ) );
	wp_send_json_success();
}
add_action( 'wp_ajax_ct_sw_event', 'custom_theme_wheel_event' );
add_action( 'wp_ajax_nopriv_ct_sw_event', 'custom_theme_wheel_event' );

/*
|----------------------------------------------------------------------
| Coupon application — shared by Quick Order and classic checkout
|----------------------------------------------------------------------
*/

/**
 * Load a wheel-minted coupon by code. Only coupons carrying _ct_sw_prize
 * count — a customer must not pass any arbitrary coupon through the
 * Quick Order hidden field.
 *
 * @param string $code Coupon code.
 * @return WC_Coupon|null
 */
function ct_wheel_coupon( $code ) {
	$code   = sanitize_text_field( $code );
	$coupon = new WC_Coupon( $code );
	if ( ! $coupon->get_id() || '' === (string) $coupon->get_meta( '_ct_sw_prize' ) ) {
		return null;
	}
	return $coupon;
}

/**
 * Whether a wheel coupon is still usable (exists, unexpired, not burnt,
 * phone binding satisfied, min spend met).
 *
 * @param WC_Coupon $coupon Coupon.
 * @param string    $phone  Phone the order carries (normalized).
 * @param float     $subtotal Order/cart subtotal for min_spend.
 * @param bool      $check_phone Whether to enforce the phone binding —
 *               false at cart-apply time (billing phone not typed yet;
 *               the binding re-checks at checkout validation).
 * @return bool
 */
function ct_wheel_coupon_ok( $coupon, $phone = '', $subtotal = 0, $check_phone = true ) {
	if ( ! $coupon || ! $coupon->get_id() ) {
		return false;
	}
	$limit = (int) $coupon->get_usage_limit();
	if ( $limit && (int) $coupon->get_usage_count() >= $limit ) {
		return false;
	}
	$exp = $coupon->get_date_expires();
	if ( $exp && $exp->getTimestamp() < time() ) {
		return false;
	}
	$bound = (string) $coupon->get_meta( '_ct_sw_phone' );
	if ( $check_phone && '' !== $bound ) {
		$norm = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $phone ) : $phone;
		if ( '' === $norm || $norm !== $bound ) {
			return false;
		}
	}
	$min = (float) $coupon->get_minimum_amount();
	if ( $min > 0 && $subtotal < $min ) {
		return false;
	}
	return true;
}

/**
 * Apply a wheel coupon onto a created WC order — the Quick Order path.
 * Never blocks the order: a bad/expired/mismatched code just leaves an
 * order note and the order proceeds at full price.
 *
 * @param WC_Order $order Order being built (items + shipping already set).
 * @param string   $code  Posted coupon code.
 * @param string   $phone Order billing phone (normalized upstream).
 * @return bool True when a coupon was applied.
 */
function custom_theme_wheel_apply_order( $order, $code, $phone = '' ) {
	$code = sanitize_text_field( $code );
	if ( '' === $code || ! $order instanceof WC_Order || ! custom_theme_wheel_enabled() ) {
		return false;
	}
	$coupon = ct_wheel_coupon( $code );
	if ( ! $coupon ) {
		$order->add_order_note( sprintf( 'Spin-wheel code "%s" ignored — not a valid wheel coupon.', $code ) );
		return false;
	}
	if ( ! ct_wheel_coupon_ok( $coupon, $phone, (float) $order->get_subtotal() ) ) {
		$order->add_order_note( sprintf( 'Spin-wheel coupon %s rejected (expired, used, min spend or phone mismatch).', $coupon->get_code() ) );
		return false;
	}

	$type = (string) $coupon->get_meta( '_ct_sw_type' );
	$applied = $order->apply_coupon( $coupon );

	if ( is_wp_error( $applied ) ) {
		$order->add_order_note( sprintf( 'Spin-wheel coupon %s failed to apply: %s', $coupon->get_code(), $applied->get_error_message() ) );
		return false;
	}

	// Free delivery — zero the manual QO shipping line so the invoice
	// reads like a WC free-shipping order.
	if ( 'free_ship' === $type ) {
		foreach ( $order->get_items( 'shipping' ) as $ship ) {
			$ship->set_total( '0' );
			$ship->set_method_title( trim( $ship->get_method_title() ) . ' (' . __( 'Free', 'custom-theme' ) . ')' );
			$ship->save();
		}
	}

	// Gift — append a zero-priced line item so the invoice/packing list
	// shows it like a regular item marked free.
	if ( 'gift' === $type ) {
		$gift_id = absint( $coupon->get_meta( '_ct_sw_gift' ) );
		$gift    = $gift_id ? wc_get_product( $gift_id ) : null;
		if ( $gift && $gift->is_purchasable() ) {
			$item = new WC_Order_Item_Product();
			$item->set_product( $gift );
			$item->set_quantity( 1 );
			$item->set_name( $gift->get_name() . ' (' . __( 'Free Gift', 'custom-theme' ) . ')' );
			$item->set_subtotal( 0 );
			$item->set_total( 0 );
			$item->add_meta_data( '_ct_sw_gift', 1, true );
			$order->add_item( $item );
		}
	}

	$order->update_meta_data( '_ct_sw_code', $coupon->get_code() );
	$order->update_meta_data( '_ct_sw_prize', (string) $coupon->get_meta( '_ct_sw_prize' ) );
	ct_wheel_stat_bump( 'redeems' );
	return true;
}

/*
|----------------------------------------------------------------------
| Classic checkout wiring
|----------------------------------------------------------------------
*/

/**
 * ?ct_spin_apply=CODE&ct_sw_pid=ID — applies the wheel coupon to the
 * live cart and sends the buyer onward. Runs at wp_loaded:30.
 *
 * The context product is NOT blindly added — the winner may want a
 * different product entirely. mironebd_wheel_apply_mode decides:
 *  - smart  (default): add the context product only when the cart is
 *    empty and it is a simple/purchasable/in-stock item; a filled cart
 *    gets the coupon alone; an empty cart with no usable product goes
 *    to the shop page with a "pick something" notice.
 *  - always: previous behavior — add the context product whenever valid.
 *  - never:  never add; empty cart → shop redirect.
 */
function custom_theme_wheel_apply_url() {
	if ( is_admin() || empty( $_GET['ct_spin_apply'] ) || ! function_exists( 'WC' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$code   = sanitize_text_field( wp_unslash( $_GET['ct_spin_apply'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$pid    = isset( $_GET['ct_sw_pid'] ) ? absint( $_GET['ct_sw_pid'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$coupon = ct_wheel_coupon( $code );

	if ( function_exists( 'wc_load_cart' ) && ! WC()->cart ) {
		wc_load_cart();
	}
	if ( ! WC()->cart ) {
		return;
	}

	$mode = get_theme_mod( 'mironebd_wheel_apply_mode', 'smart' );
	if ( 'always' === $mode || ( 'never' !== $mode && WC()->cart->is_empty() ) ) {
		$p = $pid ? wc_get_product( $pid ) : null;
		if ( $p && $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() ) {
			WC()->cart->add_to_cart( $pid );
		}
	}

	if ( $coupon && ct_wheel_coupon_ok( $coupon, '', (float) WC()->cart->get_subtotal(), false ) ) {
		if ( ! WC()->cart->has_discount( $coupon->get_code() ) ) {
			WC()->cart->apply_coupon( $coupon->get_code() );
		}
		wc_add_notice(
			sprintf(
				/* translators: %s: coupon code */
				__( 'Coupon %s applied — offer locked in!', 'custom-theme' ),
				'<strong>' . esc_html( $coupon->get_code() ) . '</strong>'
			),
			'success'
		);
	} else {
		wc_add_notice( __( 'That offer code is no longer valid.', 'custom-theme' ), 'error' );
	}

	// Empty cart → checkout is a dead end; send the buyer to the shop
	// with the offer saved (coupon already applied to the cart).
	if ( WC()->cart->is_empty() && function_exists( 'wc_get_page_permalink' ) ) {
		wc_add_notice( __( 'Pick a product — your offer stays applied at checkout.', 'custom-theme' ), 'notice' );
		wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
		exit;
	}

	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}
add_action( 'wp_loaded', 'custom_theme_wheel_apply_url', 30 );

/**
 * Free-delivery prize — zero every shipping rate while a free_ship wheel
 * coupon sits on the cart.
 *
 * @param array $rates Package rates.
 * @return array
 */
function custom_theme_wheel_free_ship_rates( $rates ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $rates;
	}
	foreach ( WC()->cart->get_applied_coupons() as $code ) {
		$coupon = ct_wheel_coupon( $code );
		if ( $coupon && 'free_ship' === (string) $coupon->get_meta( '_ct_sw_type' ) ) {
			foreach ( $rates as $rate ) {
				$rate->cost  = 0;
				$rate->taxes = array();
			}
			break;
		}
	}
	return $rates;
}
add_filter( 'woocommerce_package_rates', 'custom_theme_wheel_free_ship_rates' );

/**
 * Checkout order creation — stamp the wheel meta and attach the gift
 * line item when a gift coupon is on the order.
 *
 * @param WC_Order $order Order being created.
 */
function custom_theme_wheel_checkout_order( $order ) {
	if ( ! custom_theme_wheel_enabled() || ! $order instanceof WC_Order ) {
		return;
	}
	foreach ( $order->get_coupon_codes() as $code ) {
		$coupon = ct_wheel_coupon( $code );
		if ( ! $coupon ) {
			continue;
		}
		ct_wheel_stat_bump( 'redeems' );
		$order->update_meta_data( '_ct_sw_code', $coupon->get_code() );
		$order->update_meta_data( '_ct_sw_prize', (string) $coupon->get_meta( '_ct_sw_prize' ) );
		if ( 'gift' === (string) $coupon->get_meta( '_ct_sw_type' ) ) {
			$gift_id = absint( $coupon->get_meta( '_ct_sw_gift' ) );
			$gift    = $gift_id ? wc_get_product( $gift_id ) : null;
			if ( $gift && $gift->is_purchasable() ) {
				$item = new WC_Order_Item_Product();
				$item->set_product( $gift );
				$item->set_quantity( 1 );
				$item->set_name( $gift->get_name() . ' (' . __( 'Free Gift', 'custom-theme' ) . ')' );
				$item->set_subtotal( 0 );
				$item->set_total( 0 );
				$item->add_meta_data( '_ct_sw_gift', 1, true );
				$order->add_item( $item );
			}
		}
	}
}
add_action( 'woocommerce_checkout_create_order', 'custom_theme_wheel_checkout_order' );

/**
 * Phone binding on the classic checkout — a phone-bound wheel coupon
 * only applies when the billing phone matches the spin-time number.
 * Mismatch drops the coupon (order continues) unless strict mode is on.
 *
 * @param array    $data   Posted checkout data.
 * @param WP_Error $errors Validation errors.
 */
function custom_theme_wheel_checkout_bind( $data, $errors ) {
	if ( ! custom_theme_wheel_enabled() || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$posted = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$norm   = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $posted ) : $posted;
	foreach ( WC()->cart->get_applied_coupons() as $code ) {
		$coupon = ct_wheel_coupon( $code );
		if ( ! $coupon ) {
			continue;
		}
		$bound = (string) $coupon->get_meta( '_ct_sw_phone' );
		if ( '' === $bound || $bound === $norm ) {
			continue;
		}
		WC()->cart->remove_coupon( $code );
		$msg = sprintf(
			/* translators: %s: coupon code */
			__( 'Offer code %s belongs to a different mobile number — it was removed.', 'custom-theme' ),
			$coupon->get_code()
		);
		if ( get_theme_mod( 'mironebd_wheel_phone_strict', false ) ) {
			$errors->add( 'wheel_phone', $msg );
		} else {
			wc_add_notice( $msg, 'notice' );
		}
	}
}
add_action( 'woocommerce_after_checkout_validation', 'custom_theme_wheel_checkout_bind', 20, 2 );

/*
|----------------------------------------------------------------------
| Storefront shell — launcher + modal skeleton (identical for everyone)
|----------------------------------------------------------------------
*/

/**
 * Whether the wheel should render on this request.
 *
 * @return bool
 */
function custom_theme_wheel_page_ok() {
	if ( ! custom_theme_wheel_enabled() || is_admin() ) {
		return false;
	}
	$pages = get_theme_mod( 'mironebd_wheel_pages', 'product_only' );
	if ( 'all' === $pages ) {
		return true;
	}
	if ( 'catalog' === $pages ) {
		return ( function_exists( 'is_product' ) && is_product() )
			|| ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) );
	}
	return function_exists( 'is_product' ) && is_product();
}

/**
 * Print the launcher + modal skeleton in the footer. Per-user data
 * (spin state, coupon) NEVER renders here — JS fills it via AJAX.
 *
 * Three identical-for-everyone pieces:
 *  1. --ct-sw-* color vars from the merchant's Customizer picks.
 *  2. The wheel shell — only on mironebd_wheel_pages pages.
 *  3. The reminder card — on every frontend page; whether it ever
 *     shows is decided client-side by the stored coupon check.
 */
function custom_theme_wheel_footer() {
	if ( ! custom_theme_wheel_enabled() || is_admin() ) {
		return;
	}

	// Wheel styling vars — same string for every visitor, cache-safe.
	$vars = array(
		'launch'  => get_theme_mod( 'mironebd_wheel_c_launch', '#ff9b05' ),
		'modal'   => get_theme_mod( 'mironebd_wheel_c_modal', '#ffffff' ),
		'title'   => get_theme_mod( 'mironebd_wheel_c_title', '#1a1a1a' ),
		'hub'     => get_theme_mod( 'mironebd_wheel_c_hub', '#ff9b05' ),
		'pointer' => get_theme_mod( 'mironebd_wheel_c_pointer', '#d5222b' ),
		'border'  => get_theme_mod( 'mironebd_wheel_c_border', '#1a1a1a' ),
	);
	echo '<style>.ct-wheel,.ct-wheel-remind{';
	foreach ( $vars as $k => $v ) {
		$v = sanitize_hex_color( $v );
		if ( $v ) {
			echo '--ct-sw-' . esc_attr( $k ) . ':' . esc_attr( $v ) . ';';
		}
	}
	$lblsize = absint( get_theme_mod( 'mironebd_wheel_label_size', 0 ) );
	if ( $lblsize ) {
		echo '--ct-sw-labelsize:' . (int) $lblsize . 'px;';
	}
	echo '}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	if ( custom_theme_wheel_page_ok() ) :
	$pid = function_exists( 'is_product' ) && is_product() ? get_the_ID() : 0;
	?>
	<div class="ct-wheel" id="ctWheel" data-pid="<?php echo esc_attr( $pid ); ?>" hidden>
		<div class="ct-wheel-hint" id="ctWheelHint" hidden>
			<button type="button" class="ct-wheel-hint-msg" id="ctWheelHintMsg"></button>
			<button type="button" class="ct-wheel-hint-x" id="ctWheelHintX" aria-label="<?php esc_attr_e( 'Dismiss', 'custom-theme' ); ?>">&times;</button>
		</div>
		<button type="button" class="ct-wheel-launch" id="ctWheelLaunch" aria-label="<?php esc_attr_e( 'Open offer wheel', 'custom-theme' ); ?>">
			<span class="ct-wheel-launch-icon">&#127922;</span>
		</button>
		<div class="ct-wheel-overlay" id="ctWheelOverlay">
			<div class="ct-wheel-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Spin the offer wheel', 'custom-theme' ); ?>">
				<button type="button" class="ct-wheel-close" id="ctWheelClose" aria-label="<?php esc_attr_e( 'Close', 'custom-theme' ); ?>">&times;</button>
				<div class="ct-wheel-stage" id="ctWheelStage">
					<h3 class="ct-wheel-title" id="ctWheelTitle"></h3>
					<p class="ct-wheel-sub" id="ctWheelSub"></p>
					<div class="ct-wheel-disc-wrap">
						<div class="ct-wheel-pointer" aria-hidden="true"></div>
						<div class="ct-wheel-disc" id="ctWheelDisc"></div>
						<button type="button" class="ct-wheel-hub" id="ctWheelSpin"></button>
					</div>
					<div class="ct-wheel-phone" id="ctWheelPhone" hidden>
						<input type="tel" id="ctWheelPhoneInput" maxlength="11" inputmode="numeric" autocomplete="tel">
					</div>
					<p class="ct-wheel-err" id="ctWheelErr" hidden></p>
				</div>
				<div class="ct-wheel-result" id="ctWheelResult" hidden>
					<h3 class="ct-wheel-rtitle" id="ctWheelRTitle"></h3>
					<p class="ct-wheel-rlabel" id="ctWheelRLabel"></p>
					<div class="ct-wheel-code" id="ctWheelCodeWrap" hidden>
						<code id="ctWheelCode"></code>
						<button type="button" class="ct-wheel-copy" id="ctWheelCopy"></button>
					</div>
					<p class="ct-wheel-exp" id="ctWheelExp" hidden></p>
					<p class="ct-wheel-limit" id="ctWheelLimit" hidden></p>
					<div class="ct-wheel-cta">
						<a class="ct-wheel-apply" id="ctWheelApply" href="#" hidden></a>
						<button type="button" class="ct-wheel-qo" id="ctWheelQO" hidden></button>
					</div>
				</div>
			</div>
		</div>
		<input type="text" name="sw_website" class="ct-wheel-hp" id="ctWheelHp" tabindex="-1" autocomplete="off" aria-hidden="true">
		<input type="hidden" name="ct_ts" class="ct-ts" id="ctWheelTs" value="">
	</div>
	<?php
	endif; // custom_theme_wheel_page_ok
	?>
	<div class="ct-wheel-remind" id="ctWheelRemind" hidden>
		<div class="ct-wheel-remind-box" role="dialog" aria-label="<?php esc_attr_e( 'Your saved offer', 'custom-theme' ); ?>">
			<button type="button" class="ct-wheel-remind-x" id="ctWheelRemindX" aria-label="<?php esc_attr_e( 'Close', 'custom-theme' ); ?>">&times;</button>
			<h4 class="ct-wheel-remind-title" id="ctWheelRemindTitle"></h4>
			<p class="ct-wheel-remind-sub" id="ctWheelRemindSub"></p>
			<div class="ct-wheel-code ct-wheel-remind-code">
				<code id="ctWheelRemindCode"></code>
				<button type="button" class="ct-wheel-copy" id="ctWheelRemindCopy"></button>
			</div>
			<p class="ct-wheel-exp" id="ctWheelRemindExp" hidden></p>
			<p class="ct-wheel-limit" id="ctWheelRemindLimit" hidden></p>
			<button type="button" class="ct-wheel-qo" id="ctWheelRemindUse" hidden></button>
			<a class="ct-wheel-apply" id="ctWheelRemindApply" href="#" hidden></a>
			<button type="button" class="ct-wheel-remind-later" id="ctWheelRemindLater"></button>
		</div>
		<input type="text" name="sw_website" class="ct-wheel-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
		<input type="hidden" name="ct_ts" class="ct-ts" value="">
	</div>
	<?php
}
add_action( 'wp_footer', 'custom_theme_wheel_footer' );

/*
|----------------------------------------------------------------------
| Admin — WooCommerce → Spin Wheel manager page
|----------------------------------------------------------------------
*/

/**
 * Register the submenu.
 */
function custom_theme_wheel_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Spin Wheel', 'custom-theme' ),
		__( 'Spin Wheel', 'custom-theme' ),
		'manage_woocommerce',
		'ct-spin-wheel',
		'custom_theme_wheel_page'
	);
}
add_action( 'admin_menu', 'custom_theme_wheel_menu', 99 );

/**
 * Handle save — rebuilds the cf_wheel_prizes textarea lines, so the
 * Customizer textarea and this table always edit the same data.
 */
function custom_theme_wheel_save() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'ct_spin_wheel' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}

	$types  = array( 'percent', 'fixed', 'free_ship', 'gift', 'none' );
	$tiers  = array( 'all', 'low', 'high' );
	$lines  = array();
	$prizes = isset( $_POST['ct_prize'] ) ? (array) wp_unslash( $_POST['ct_prize'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( $prizes as $slug => $row ) {
		$slug = sanitize_title( $slug );
		if ( '' === $slug || strlen( $slug ) > 30 || ! empty( $row['delete'] ) ) {
			continue;
		}
		$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
		if ( '' === $label ) {
			continue;
		}
		$type  = isset( $row['type'] ) && in_array( $row['type'], $types, true ) ? $row['type'] : 'none';
		$tier  = isset( $row['tier'] ) && in_array( $row['tier'], $tiers, true ) ? $row['tier'] : 'all';
		$color = isset( $row['color'] ) ? sanitize_hex_color( $row['color'] ) : '';
		$tcolor = isset( $row['tcolor'] ) ? sanitize_hex_color( $row['tcolor'] ) : '';
		$lines[] = implode(
			' | ',
			array(
				$slug,
				$label,
				$type,
				isset( $row['value'] ) ? absint( $row['value'] ) : 0,
				isset( $row['weight'] ) ? absint( $row['weight'] ) : 10,
				$color ? $color : '#333333',
				$tier,
				isset( $row['min_spend'] ) ? absint( $row['min_spend'] ) : 0,
				$tcolor ? $tcolor : '#ffffff',
				! empty( $row['active'] ) ? 1 : 0,
				isset( $row['cap'] ) ? absint( $row['cap'] ) : 0,
				isset( $row['expiry_h'] ) ? absint( $row['expiry_h'] ) : 0,
			)
		);
	}

	$error = '';
	if ( ! empty( $_POST['ct_new_label'] ) ) {
		$label = sanitize_text_field( wp_unslash( $_POST['ct_new_label'] ) );
		$slug  = isset( $_POST['ct_new_slug'] ) && '' !== trim( (string) $_POST['ct_new_slug'] )
			? sanitize_title( wp_unslash( $_POST['ct_new_slug'] ) )
			: sanitize_title( $label );
		$type  = isset( $_POST['ct_new_type'] ) && in_array( $_POST['ct_new_type'], $types, true ) ? sanitize_key( wp_unslash( $_POST['ct_new_type'] ) ) : 'none';
		$tier  = isset( $_POST['ct_new_tier'] ) && in_array( $_POST['ct_new_tier'], $tiers, true ) ? sanitize_key( wp_unslash( $_POST['ct_new_tier'] ) ) : 'all';
		$color  = isset( $_POST['ct_new_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['ct_new_color'] ) ) : '';
		$tcolor = isset( $_POST['ct_new_tcolor'] ) ? sanitize_hex_color( wp_unslash( $_POST['ct_new_tcolor'] ) ) : '';

		if ( '' === $slug || strlen( $slug ) > 30 ) {
			$error = 'invalid_slug';
		} elseif ( isset( ct_wheel_prizes()[ $slug ] ) ) {
			$error = 'duplicate';
		} else {
			$lines[] = implode(
				' | ',
				array(
					$slug,
					$label,
					$type,
					isset( $_POST['ct_new_value'] ) ? absint( wp_unslash( $_POST['ct_new_value'] ) ) : 0,
					isset( $_POST['ct_new_weight'] ) ? absint( wp_unslash( $_POST['ct_new_weight'] ) ) : 10,
					$color ? $color : '#ff9b05',
					$tier,
					isset( $_POST['ct_new_min'] ) ? absint( wp_unslash( $_POST['ct_new_min'] ) ) : 0,
					$tcolor ? $tcolor : '#ffffff',
					1,
					isset( $_POST['ct_new_cap'] ) ? absint( wp_unslash( $_POST['ct_new_cap'] ) ) : 0,
					isset( $_POST['ct_new_expiry'] ) ? absint( wp_unslash( $_POST['ct_new_expiry'] ) ) : 0,
				)
			);
		}
	}

	if ( ! $error ) {
		set_theme_mod( 'cf_wheel_prizes', implode( "\n", $lines ) );
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}
	wp_safe_redirect( admin_url( 'admin.php?page=ct-spin-wheel&ct_msg=' . ( $error ? $error : 'saved' ) ) );
	exit;
}
add_action( 'admin_post_ct_save_wheel', 'custom_theme_wheel_save' );

/**
 * Testing tools — wipe every one-spin lock + IP rate-limit transient so
 * a merchant can re-test the wheel immediately instead of waiting out
 * the lock window. Optionally resets win stats (which also resets the
 * prize caps, since caps count from those stats).
 */
function custom_theme_wheel_tools() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'ct_sw_tools' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}
	global $wpdb;
	$locks = ! empty( $_POST['ct_tool_locks'] );
	$stats = ! empty( $_POST['ct_tool_stats'] );
	if ( $locks ) {
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_ct_sw_done_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_ct_sw_done_' ) . '%',
				$wpdb->esc_like( '_transient_ct_sw_rl_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_ct_sw_rl_' ) . '%'
			)
		);
	}
	if ( $stats ) {
		delete_option( 'ct_sw_stats' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=ct-spin-wheel&ct_msg=' . ( ( $locks || $stats ) ? 'cleared' : 'noop' ) ) );
	exit;
}
add_action( 'admin_post_ct_sw_tools', 'custom_theme_wheel_tools' );

/**
 * Admin page styling + live wheel preview script — scoped to our screen.
 */
function custom_theme_wheel_admin_head() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'woocommerce_page_ct-spin-wheel' !== $screen->id ) {
		return;
	}
	echo '<style>'
		. '.ct-sw-table td{vertical-align:middle;}'
		. '.ct-sw-table input[type=text],.ct-sw-table input[type=number]{width:100%;max-width:140px;}'
		. '.ct-sw-table td input[name$="[label]"]{min-width:150px;}'
		. '.ct-sw-table input[type=color]{width:42px;height:30px;padding:2px;border:1px solid #c3c4c7;cursor:pointer;}'
		. '.ct-sw-table select{max-width:110px;}'
		. '.ct-sw-wrap{display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start;}'
		. '.ct-sw-preview{flex:0 0 340px;padding:16px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;text-align:center;}'
		. '.ct-sw-disc{width:300px;height:300px;border-radius:50%;margin:0 auto;position:relative;transition:transform 3s cubic-bezier(.12,.8,.2,1);border:6px solid #1a1a1a;}'
		. '.ct-sw-ptr{width:0;height:0;border-left:12px solid transparent;border-right:12px solid transparent;border-top:20px solid #d5222b;margin:0 auto -8px;position:relative;z-index:2;}'
		. '.ct-sw-add{max-width:720px;margin-top:24px;padding:16px 20px;background:#fff;border:1px solid #c3c4c7;}'
		. '.ct-sw-add label{font-weight:600;display:block;margin:12px 0 4px;}'
		. '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'admin_head', 'custom_theme_wheel_admin_head' );

/**
 * Render the Spin Wheel manager.
 */
function custom_theme_wheel_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$list  = ct_wheel_prizes();
	$msg   = isset( $_GET['ct_msg'] ) ? sanitize_key( $_GET['ct_msg'] ) : '';
	$stats = (array) get_option( 'ct_sw_stats', array( 'spins' => 0, 'wins' => array() ) );
	$types = array(
		'percent'   => __( '% discount', 'custom-theme' ),
		'fixed'     => __( 'Flat ৳ discount', 'custom-theme' ),
		'free_ship' => __( 'Free delivery', 'custom-theme' ),
		'gift'      => __( 'Free gift (product id)', 'custom-theme' ),
		'none'      => __( 'No prize (try again)', 'custom-theme' ),
	);
	$tiers = array(
		'all'  => __( 'Everywhere', 'custom-theme' ),
		'low'  => __( 'Low-price products', 'custom-theme' ),
		'high' => __( 'High-price products', 'custom-theme' ),
	);

	// Per-tier weight totals → real win probability per slice.
	$tier_totals = array( 'all' => 0, 'low' => 0, 'high' => 0 );
	foreach ( $list as $p ) {
		foreach ( array( 'low', 'high' ) as $t ) {
			if ( 'all' === $p['tier'] || $p['tier'] === $t ) {
				$tier_totals[ $t ] += $p['weight'];
			}
		}
		$tier_totals['all'] += $p['weight'];
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Spin Wheel — Lucky Offers', 'custom-theme' ); ?></h1>
		<p><?php esc_html_e( 'Same data as Customize → Spin Wheel (the cf_wheel_prizes textarea). Slugs are fixed after creation; everything else stays editable — label, type, value, weight, slice + text color, tier, min spend, win cap, per-prize expiry and the On switch. Removing a prize never affects coupons already minted. Win caps count minted coupons from the stats below — resetting stats also resets caps.', 'custom-theme' ); ?></p>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Prizes saved.', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'invalid_slug' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'That slug is invalid (max 30 chars, lowercase letters/numbers/hyphens).', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'duplicate' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'A prize with that slug already exists.', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'cleared' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Testing data cleared — spins can run again immediately.', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'noop' === $msg ) : ?>
			<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Nothing selected to clear.', 'custom-theme' ); ?></p></div>
		<?php endif; ?>

		<div class="ct-sw-wrap">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="flex:1;min-width:560px;">
				<input type="hidden" name="action" value="ct_save_wheel" />
				<?php wp_nonce_field( 'ct_spin_wheel' ); ?>

				<table class="widefat striped ct-sw-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Label', 'custom-theme' ); ?></th>
							<th><?php esc_html_e( 'Type', 'custom-theme' ); ?></th>
							<th style="width:90px;"><?php esc_html_e( 'Value', 'custom-theme' ); ?></th>
							<th style="width:80px;"><?php esc_html_e( 'Weight', 'custom-theme' ); ?></th>
							<th style="width:100px;"><?php esc_html_e( 'Slice / text', 'custom-theme' ); ?></th>
							<th><?php esc_html_e( 'Tier', 'custom-theme' ); ?></th>
							<th style="width:80px;"><?php esc_html_e( 'Min spend ৳', 'custom-theme' ); ?></th>
							<th style="width:70px;"><?php esc_html_e( 'Cap', 'custom-theme' ); ?></th>
							<th style="width:70px;"><?php esc_html_e( 'Expiry h', 'custom-theme' ); ?></th>
							<th style="width:60px;"><?php esc_html_e( 'Win %', 'custom-theme' ); ?></th>
							<th style="width:50px;"><?php esc_html_e( 'On', 'custom-theme' ); ?></th>
							<th style="width:60px;"><?php esc_html_e( 'Remove', 'custom-theme' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $list as $slug => $p ) :
							$ttot = $tier_totals[ 'all' === $p['tier'] ? 'all' : $p['tier'] ];
							$pct  = $ttot ? round( $p['weight'] / $ttot * 100, 1 ) : 0;
							?>
						<tr data-slug="<?php echo esc_attr( $slug ); ?>">
							<td><input type="text" name="ct_prize[<?php echo esc_attr( $slug ); ?>][label]" value="<?php echo esc_attr( $p['label'] ); ?>" /></td>
							<td>
								<select name="ct_prize[<?php echo esc_attr( $slug ); ?>][type]">
									<?php foreach ( $types as $tv => $tl ) : ?>
										<option value="<?php echo esc_attr( $tv ); ?>" <?php selected( $p['type'], $tv ); ?>><?php echo esc_html( $tl ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" name="ct_prize[<?php echo esc_attr( $slug ); ?>][value]" value="<?php echo esc_attr( $p['value'] ); ?>" min="0" /></td>
							<td><input type="number" name="ct_prize[<?php echo esc_attr( $slug ); ?>][weight]" value="<?php echo esc_attr( $p['weight'] ); ?>" min="0" /></td>
							<td>
								<input type="color" name="ct_prize[<?php echo esc_attr( $slug ); ?>][color]" value="<?php echo esc_attr( $p['color'] ); ?>" title="<?php esc_attr_e( 'Slice color', 'custom-theme' ); ?>" />
								<input type="color" name="ct_prize[<?php echo esc_attr( $slug ); ?>][tcolor]" value="<?php echo esc_attr( $p['tcolor'] ); ?>" title="<?php esc_attr_e( 'Label text color', 'custom-theme' ); ?>" />
							</td>
							<td>
								<select name="ct_prize[<?php echo esc_attr( $slug ); ?>][tier]">
									<?php foreach ( $tiers as $tv => $tl ) : ?>
										<option value="<?php echo esc_attr( $tv ); ?>" <?php selected( $p['tier'], $tv ); ?>><?php echo esc_html( $tl ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" name="ct_prize[<?php echo esc_attr( $slug ); ?>][min_spend]" value="<?php echo esc_attr( $p['min_spend'] ); ?>" min="0" /></td>
							<td><input type="number" name="ct_prize[<?php echo esc_attr( $slug ); ?>][cap]" value="<?php echo esc_attr( $p['cap'] ); ?>" min="0" title="<?php esc_attr_e( 'Max wins, 0 = unlimited', 'custom-theme' ); ?>" /></td>
							<td><input type="number" name="ct_prize[<?php echo esc_attr( $slug ); ?>][expiry_h]" value="<?php echo esc_attr( $p['expiry_h'] ); ?>" min="0" title="<?php esc_attr_e( 'Coupon expiry hours, 0 = global', 'custom-theme' ); ?>" /></td>
							<td><code><?php echo esc_html( $pct ); ?>%</code></td>
							<td><input type="checkbox" name="ct_prize[<?php echo esc_attr( $slug ); ?>][active]" value="1" <?php checked( $p['active'] ); ?> /></td>
							<td><input type="checkbox" name="ct_prize[<?php echo esc_attr( $slug ); ?>][delete]" value="1" /></td>
						</tr>
						<?php endforeach; ?>
						<?php if ( empty( $list ) ) : ?>
							<tr><td colspan="12"><?php esc_html_e( 'No prizes yet — add one below.', 'custom-theme' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>

				<div class="ct-sw-add">
					<h2 style="margin-top:0;"><?php esc_html_e( 'Add new prize', 'custom-theme' ); ?></h2>
					<label for="ct_new_label"><?php esc_html_e( 'Label (shown on the wheel)', 'custom-theme' ); ?></label>
					<input type="text" id="ct_new_label" name="ct_new_label" class="regular-text" />
					<label for="ct_new_slug"><?php esc_html_e( 'Slug — optional, auto-created from the label', 'custom-theme' ); ?></label>
					<input type="text" id="ct_new_slug" name="ct_new_slug" class="regular-text" placeholder="flat75" />
					<label for="ct_new_type"><?php esc_html_e( 'Type', 'custom-theme' ); ?></label>
					<select id="ct_new_type" name="ct_new_type">
						<?php foreach ( $types as $tv => $tl ) : ?>
							<option value="<?php echo esc_attr( $tv ); ?>"><?php echo esc_html( $tl ); ?></option>
						<?php endforeach; ?>
					</select>
					<label for="ct_new_value"><?php esc_html_e( 'Value — %, flat ৳, or gift product ID (0 for none)', 'custom-theme' ); ?></label>
					<input type="number" id="ct_new_value" name="ct_new_value" value="0" min="0" />
					<label for="ct_new_weight"><?php esc_html_e( 'Weight (relative probability)', 'custom-theme' ); ?></label>
					<input type="number" id="ct_new_weight" name="ct_new_weight" value="10" min="0" />
					<label for="ct_new_color"><?php esc_html_e( 'Slice color', 'custom-theme' ); ?></label>
					<input type="color" id="ct_new_color" name="ct_new_color" value="#ff9b05" />
					<label for="ct_new_tcolor"><?php esc_html_e( 'Slice text color', 'custom-theme' ); ?></label>
					<input type="color" id="ct_new_tcolor" name="ct_new_tcolor" value="#ffffff" />
					<label for="ct_new_tier"><?php esc_html_e( 'Tier', 'custom-theme' ); ?></label>
					<select id="ct_new_tier" name="ct_new_tier">
						<?php foreach ( $tiers as $tv => $tl ) : ?>
							<option value="<?php echo esc_attr( $tv ); ?>"><?php echo esc_html( $tl ); ?></option>
						<?php endforeach; ?>
					</select>
					<label for="ct_new_min"><?php esc_html_e( 'Minimum spend ৳ (0 = none)', 'custom-theme' ); ?></label>
					<input type="number" id="ct_new_min" name="ct_new_min" value="0" min="0" />
					<label for="ct_new_cap"><?php esc_html_e( 'Win cap — max times this prize can be won (0 = unlimited)', 'custom-theme' ); ?></label>
					<input type="number" id="ct_new_cap" name="ct_new_cap" value="0" min="0" />
					<label for="ct_new_expiry"><?php esc_html_e( 'Coupon expiry hours (0 = global setting)', 'custom-theme' ); ?></label>
					<input type="number" id="ct_new_expiry" name="ct_new_expiry" value="0" min="0" />
				</div>

				<?php submit_button( __( 'Save changes', 'custom-theme' ) ); ?>
			</form>

			<div class="ct-sw-preview">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Live preview', 'custom-theme' ); ?></h2>
				<div class="ct-sw-ptr"></div>
				<div class="ct-sw-disc" id="ctSwDisc"></div>
				<p class="description"><?php esc_html_e( 'All prizes shown (tiers ignored in preview). Colors update live from the table.', 'custom-theme' ); ?></p>
				<button type="button" class="button" id="ctSwTest"><?php esc_html_e( 'Test spin', 'custom-theme' ); ?></button>
			</div>
		</div>

		<p class="description">
			<?php
			printf(
				/* translators: %d: total spins */
				esc_html__( 'Total spins so far: %d.', 'custom-theme' ),
				isset( $stats['spins'] ) ? (int) $stats['spins'] : 0
			);
			$funnel = array(
				'opens'   => __( 'Auto-opens', 'custom-theme' ),
				'closes'  => __( 'Closed without spinning', 'custom-theme' ),
				'reminds' => __( 'Reminder opens', 'custom-theme' ),
				'redeems' => __( 'Applied to orders', 'custom-theme' ),
			);
			foreach ( $funnel as $fk => $fl ) {
				if ( ! empty( $stats[ $fk ] ) ) {
					echo ' ' . esc_html( $fl ) . ': ' . (int) $stats[ $fk ] . '.';
				}
			}
			if ( ! empty( $stats['wins'] ) ) {
				echo ' ' . esc_html__( 'Wins per prize:', 'custom-theme' ) . ' ';
				$w = array();
				foreach ( (array) $stats['wins'] as $s => $n ) {
					$w[] = esc_html( $s ) . ' — ' . (int) $n;
				}
				echo wp_kses_post( implode( ', ', $w ) );
			}
			?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ct-sw-add">
			<input type="hidden" name="action" value="ct_sw_tools" />
			<?php wp_nonce_field( 'ct_sw_tools' ); ?>
			<h2 style="margin-top:0;"><?php esc_html_e( 'Testing tools', 'custom-theme' ); ?></h2>
			<p class="description"><?php esc_html_e( 'One-spin locks and the per-IP rate limit are server-side transients — clearing them lets you re-spin right away while testing. Customer browsers also keep a local "already spun" flag: clear it with a private window or by adding ?ct_sw_reset=1 to the wheel page URL once.', 'custom-theme' ); ?></p>
			<label style="font-weight:400;"><input type="checkbox" name="ct_tool_locks" value="1" checked /> <?php esc_html_e( 'Clear all spin locks + rate limits', 'custom-theme' ); ?></label>
			<label style="font-weight:400;"><input type="checkbox" name="ct_tool_stats" value="1" /> <?php esc_html_e( 'Reset spin stats (also resets win caps)', 'custom-theme' ); ?></label>
			<?php submit_button( __( 'Clear selected', 'custom-theme' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<script>
	(function () {
		var rows = document.querySelectorAll('.ct-sw-table tbody tr[data-slug]');
		var disc = document.getElementById('ctSwDisc');
		function draw() {
			var segs = [];
			rows.forEach(function (r) {
				var label = r.querySelector('input[name$="[label]"]').value;
				var color = r.querySelector('input[name$="[color]"]').value;
				var w = parseInt(r.querySelector('input[name$="[weight]"]').value, 10) || 0;
				segs.push({ label: label, color: color, w: w });
			});
			if (!segs.length) { disc.style.background = '#ddd'; return; }
			var total = segs.reduce(function (s, x) { return s + x.w; }, 0) || segs.length;
			var acc = 0, parts = [];
			segs.forEach(function (s) {
				var share = s.w > 0 ? s.w / total : 1 / segs.length;
				parts.push(s.color + ' ' + (acc * 360) + 'deg ' + ((acc + share) * 360) + 'deg');
				acc += share;
			});
			disc.style.background = 'conic-gradient(' + parts.join(',') + ')';
		}
		rows.forEach(function (r) {
			r.querySelectorAll('input,select').forEach(function (el) { el.addEventListener('input', draw); });
		});
		draw();
		var spinning = false;
		document.getElementById('ctSwTest').addEventListener('click', function () {
			if (spinning) return;
			spinning = true;
			var deg = 1440 + Math.floor(Math.random() * 360);
			disc.style.transform = 'rotate(' + deg + 'deg)';
			setTimeout(function () { spinning = false; }, 3100);
		});
	})();
	</script>
	<?php
}
