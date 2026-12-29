<?php
/**
 * Abandoned checkout capture — saves partially-filled checkout / quick-order
 * data (name, phone, address, cart items) before the customer places the
 * order, so the merchant can call them back. Keyed by a stable
 * per-browser lead id (session/cookie fallback), auto-marked converted
 * when the order completes. Old rows purge on a daily cron.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table name helper.
 */
function custom_theme_abandoned_table() {
	global $wpdb;
	return $wpdb->prefix . 'ct_abandoned';
}

/**
 * Create the storage table (theme activation).
 */
function custom_theme_abandoned_install() {
	global $wpdb;
	$table   = custom_theme_abandoned_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		session_key varchar(64) NOT NULL,
		source varchar(20) NOT NULL DEFAULT 'checkout',
		name varchar(190) NOT NULL DEFAULT '',
		phone varchar(40) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		address text,
		items text,
		total varchar(60) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		attempts int(10) unsigned NOT NULL DEFAULT 1,
		meta text,
		PRIMARY KEY  (id),
		UNIQUE KEY session_key (session_key)
	) $charset;";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( 'ct_abandoned_db', '3' );
}
add_action( 'after_switch_theme', 'custom_theme_abandoned_install' );

/**
 * Lazy install — covers table drops or a missed activation hook.
 */
function custom_theme_abandoned_ensure() {
	if ( '3' !== get_option( 'ct_abandoned_db' ) ) {
		custom_theme_abandoned_install();
	}
}
add_action( 'init', 'custom_theme_abandoned_ensure' );

/**
 * AJAX: store/update the in-progress checkout or quick-order data.
 * Keyed by the visitor's own lead id (session/cookie fallback) — no
 * nonce needed.
 */
function custom_theme_abandoned_capture() {
	if ( ! get_theme_mod( 'cf_abandoned', true ) || ! function_exists( 'WC' ) || ! WC()->session ) {
		wp_send_json_error();
	}
	custom_theme_abandoned_ensure();

	// Flood throttle — a browser produces a handful of captures while
	// typing; 60 in 10 minutes only a script reaches.
	$abd_ip = function_exists( 'custom_theme_client_ip' )
		? custom_theme_client_ip()
		: ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	if ( '' !== $abd_ip ) {
		$abd_rk = 'ct_abd_rl_' . md5( $abd_ip );
		$abd_rc = (int) get_transient( $abd_rk );
		if ( $abd_rc >= 60 ) {
			wp_send_json_error( 'throttled' );
		}
		set_transient( $abd_rk, $abd_rc + 1, 10 * MINUTE_IN_SECONDS );
	}

	// Lead identity, most-stable first: a JS-generated id (localStorage)
	// posted with the capture, then our ct_lead cookie, then the WC guest
	// session id. The WC id regenerates per request while no session
	// cookie is pinned — a fresh non-empty id every capture used to flood
	// the list with one row per keystroke.
	$sid = isset( $_POST['lead_id'] ) ? sanitize_key( wp_unslash( $_POST['lead_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! preg_match( '/^[a-z0-9]{16,64}$/', $sid ) ) {
		$sid = isset( $_COOKIE['ct_lead'] ) ? sanitize_key( wp_unslash( $_COOKIE['ct_lead'] ) ) : '';
	}
	if ( ! preg_match( '/^[a-z0-9]{16,64}$/', $sid ) ) {
		$sid = (string) WC()->session->get_customer_id();
	}
	if ( '' === $sid || '0' === $sid ) {
		$sid = wp_generate_password( 32, false, false );
	}
	// Pin both stores so the next capture resolves to the same key: our
	// cookie is read above, and a pinned session stops WC minting a new
	// guest id per request.
	setcookie( 'ct_lead', $sid, time() + MONTH_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	WC()->session->set_customer_session_cookie( true );
	$source  = isset( $_POST['source'] ) && 'quick_order' === $_POST['source'] ? 'quick_order' : 'checkout'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$address = isset( $_POST['address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	// Nothing worth saving yet.
	if ( '' === $name && '' === $phone && '' === $email ) {
		wp_send_json_success( 'empty' );
	}

	$items = array();
	$total = '';
	if ( WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			$p = isset( $item['data'] ) ? $item['data'] : null;
			if ( $p ) {
				$items[] = $p->get_name() . ' x ' . (int) $item['quantity'];
			}
		}
		$total = wp_strip_all_tags( WC()->cart->get_total() );
	}
	if ( 'quick_order' === $source && ! empty( $_POST['product_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$p = wc_get_product( absint( $_POST['product_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $p ) {
			$qty   = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$items = array( $p->get_name() . ' x ' . $qty );
			$total = get_woocommerce_currency_symbol() . ' ' . number_format_i18n( (float) $p->get_price() * $qty );
		}
	}

	// Structured meta — product ids/qty, ad attribution, delivery zone and
	// the visitor's _fbp/_fbc cookies. Powers "Send to Processing": the
	// recovered order keeps the original click identity, so the CAPI
	// Purchase still attributes to the ad that brought the lead.
	$meta = array(
		'items' => array(),
		'utm'   => array(),
		'dc'    => isset( $_POST['dc_zone'] ) ? sanitize_key( wp_unslash( $_POST['dc_zone'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
	);
	// Time-to-fill in ms, beaconed at submit — a pasted bot form arrives
	// in milliseconds, a human takes seconds. Feeds the lead-score badge.
	if ( isset( $_POST['fill_ms'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$meta['fill_ms'] = absint( $_POST['fill_ms'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	if ( isset( $_POST['utm'] ) && is_array( $_POST['utm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		foreach ( wp_unslash( (array) $_POST['utm'] ) as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$meta['utm'][ sanitize_key( $k ) ] = sanitize_text_field( $v );
		}
	}
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $ci ) {
		$meta['items'][] = array(
			'pid' => isset( $ci['product_id'] ) ? (int) $ci['product_id'] : 0,
			'vid' => isset( $ci['variation_id'] ) ? (int) $ci['variation_id'] : 0,
			'qty' => isset( $ci['quantity'] ) ? (int) $ci['quantity'] : 1,
		);
	}
	if ( 'quick_order' === $source && ! empty( $_POST['product_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$meta['items'] = array(
			array(
				'pid' => absint( $_POST['product_id'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'vid' => isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'qty' => isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			),
		);
	}
	foreach ( array( '_fbp' => 'fbp', '_fbc' => 'fbc' ) as $ck => $k ) {
		$cv = isset( $_COOKIE[ $ck ] ) ? preg_replace( '/[^A-Za-z0-9._-]/', '', wp_unslash( $_COOKIE[ $ck ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $cv ) {
			$meta[ $k ] = $cv;
		}
	}

	global $wpdb;
	$table = custom_theme_abandoned_table();
	$now   = current_time( 'mysql' );

	// One real person retrying must not flood the list — the same
	// normalized phone inside 48h (or the same session) updates the
	// existing row instead of one row per retry. `attempts` counts
	// distinct sessions; meta.history keeps the last 5 field snapshots
	// — the trail that separates a frustrated buyer (fields change)
	// from a bot (identical payloads). Store phones normalized so
	// lookups match.
	$nphone = function_exists( 'custom_theme_courier_normalize_phone' )
		? custom_theme_courier_normalize_phone( $phone )
		: '';
	if ( '' !== $nphone ) {
		$phone = $nphone;
	}
	// Callable gate — a lead with no valid BD mobile and no real email
	// can never be called back. Bot floods lean on uncallable numbers
	// (+088…, 10-digit, non-01 strings): don't even persist the row.
	// Progressive typing still lands — captures keep firing and the row
	// appears the moment the phone completes.
	if ( '' === $nphone && strlen( $email ) < 5 ) {
		wp_send_json_success( 'uncallable' );
	}
	$trail    = array( 'name' => $name, 'address' => $address, 'ts' => $now );
	$existing = null;
	if ( '' !== $nphone ) {
		$existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT id, session_key, status, updated_at, meta FROM $table WHERE phone = %s AND status = 'pending' AND updated_at > %s ORDER BY updated_at DESC LIMIT 1",
				$nphone,
				current_datetime()->modify( '-48 hours' )->format( 'Y-m-d H:i:s' )
			)
		);
	}
	if ( ! $existing ) {
		$existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT id, session_key, status, updated_at, meta FROM $table WHERE session_key = %s LIMIT 1", $sid )
		);
	}
	if ( $existing ) {
		$old  = json_decode( (string) $existing->meta, true );
		$old  = is_array( $old ) ? $old : array();
		$hist = isset( $old['history'] ) && is_array( $old['history'] ) ? $old['history'] : array();
		$last = end( $hist );
		// Debounced typing re-sends identical fields — only a changed
		// payload earns a trail entry.
		if ( ! is_array( $last ) || ( isset( $last['name'] ) ? $last['name'] : '' ) !== $name || ( isset( $last['address'] ) ? $last['address'] : '' ) !== $address ) {
			$hist[] = $trail;
			$hist   = array_slice( $hist, -5 );
		}
		$meta['history'] = $hist;
		if ( isset( $old['lead_status'] ) ) {
			$meta['lead_status'] = $old['lead_status'];
		}
		if ( ! isset( $meta['fill_ms'] ) && isset( $old['fill_ms'] ) ) {
			$meta['fill_ms'] = $old['fill_ms'];
		}
		// A retry on a NEW session counts as another attempt; the same
		// session re-submitting just refreshes the row.
		$bump = $existing->session_key !== $sid ? ', attempts=attempts+1' : '';
		// The submit-beacon can land moments AFTER the order's convert
		// mark — a row converted within the last 10 minutes keeps its
		// status instead of being resurrected back to pending.
		$nstat = 'pending';
		if ( 'converted' === $existing->status && strtotime( (string) $existing->updated_at ) > time() - 600 ) {
			$nstat = 'converted';
		}
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE $table SET source=%s, name=%s, phone=%s, email=%s, address=%s, items=%s, total=%s, updated_at=%s, status=%s, meta=%s{$bump} WHERE id=%d",
				$source,
				$name,
				$phone,
				$email,
				$address,
				implode( ', ', $items ),
				$total,
				$now,
				$nstat,
				wp_json_encode( $meta ),
				$existing->id
			)
		);
		// A different session posting the same phone = another distinct
		// identity — feed the purchase-hold poster count (convergence
		// deletes the row-level evidence, the counter survives).
		if ( $bump && '' !== $nphone ) {
			custom_theme_abandoned_phone_bump( $nphone );
		}
		wp_send_json_success();
	}
	$meta['history'] = array( $trail );

	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"INSERT INTO $table (session_key, source, name, phone, email, address, items, total, created_at, updated_at, meta)
			 VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)",
			$sid,
			$source,
			$name,
			$phone,
			$email,
			$address,
			implode( ', ', $items ),
			$total,
			$now,
			$now,
			wp_json_encode( $meta )
		)
	);
	// Parallel bot posts race past the dedup SELECT — converge back to
	// one pending row per phone by removing superseded duplicates; the
	// newest row holds the freshest fields.
	if ( '' !== $nphone ) {
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM $table WHERE phone = %s AND status = 'pending' AND id <> %d",
				$nphone,
				$wpdb->insert_id
			)
		);
		custom_theme_abandoned_phone_bump( $nphone );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_ct_abandoned_capture', 'custom_theme_abandoned_capture' );
add_action( 'wp_ajax_nopriv_ct_abandoned_capture', 'custom_theme_abandoned_capture' );

/**
 * Count a distinct identity posting this normalized phone — the
 * purchase-hold "abd_flood" signal. Insert-path inserts and
 * cross-session updates each mean one more poster; same-session
 * refreshes do not. Convergence keeps only one row per phone, so the
 * count lives in a bounded transient instead.
 *
 * @param string $nphone Normalized 01XXXXXXXXX phone.
 */
function custom_theme_abandoned_phone_bump( $nphone ) {
	if ( '' === $nphone ) {
		return;
	}
	$key = 'ct_abd_pc_' . md5( $nphone );
	set_transient( $key, (int) get_transient( $key ) + 1, 6 * HOUR_IN_SECONDS );
}

/**
 * @param string $nphone Normalized 01XXXXXXXXX phone.
 * @return int Distinct posters seen in the counter window.
 */
function custom_theme_abandoned_phone_posters( $nphone ) {
	if ( '' === $nphone ) {
		return 0;
	}
	return (int) get_transient( 'ct_abd_pc_' . md5( $nphone ) );
}

/**
 * Mark the visitor's captured row as converted once a real order lands.
 * Covers the normal checkout; the quick-order handler calls it directly.
 */
function custom_theme_abandoned_convert() {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	global $wpdb;
	$keys = array_filter(
		array(
			isset( $_POST['ct_lead_id'] ) ? sanitize_key( wp_unslash( $_POST['ct_lead_id'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			(string) WC()->session->get_customer_id(),
			isset( $_COOKIE['ct_lead'] ) ? sanitize_key( wp_unslash( $_COOKIE['ct_lead'] ) ) : '',
		)
	);
	if ( $keys ) {
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE ' . custom_theme_abandoned_table() . " SET status = 'converted', updated_at = %s WHERE session_key IN (" . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ')',
				array_merge( array( current_time( 'mysql' ) ), $keys )
			)
		);
	}
	// Phone-deduped rows keep the FIRST session_key — the converting
	// order may land on a newer session. Match the posted billing/QO
	// phone too so a recovered-by-retry lead stops showing pending.
	$ph = '';
	foreach ( array( 'billing_phone', 'qo_phone' ) as $pf ) {
		if ( ! empty( $_POST[ $pf ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$ph = sanitize_text_field( wp_unslash( $_POST[ $pf ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			break;
		}
	}
	custom_theme_abandoned_mark_by_phone( $ph );
}
add_action( 'woocommerce_checkout_order_processed', 'custom_theme_abandoned_convert' );

/**
 * Mark pending lead rows converted by phone — exact match plus a prefix
 * match for partial numbers: a lead captured mid-typing may only hold
 * '0186376…'. Prefixes under 7 digits are ignored ('01' would match
 * every BD number). The 48h window mirrors the capture dedup.
 *
 * @param string $phone Raw or normalized phone from the order submit.
 */
function custom_theme_abandoned_mark_by_phone( $phone ) {
	if ( '' === (string) $phone ) {
		return;
	}
	if ( function_exists( 'custom_theme_courier_normalize_phone' ) ) {
		$phone = custom_theme_courier_normalize_phone( $phone );
	}
	if ( '' === $phone ) {
		return;
	}
	global $wpdb;
	$table = custom_theme_abandoned_table();
	$now   = current_time( 'mysql' );
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"UPDATE $table SET status = 'converted', updated_at = %s WHERE phone = %s AND status = 'pending'",
			$now,
			$phone
		)
	);
	// Digits-only stored phones — a raw value containing % or _ must not
	// act as a LIKE wildcard inside the CONCAT pattern.
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"UPDATE $table SET status = 'converted', updated_at = %s WHERE status = 'pending' AND phone REGEXP '^[0-9]{7,}$' AND %s LIKE CONCAT(phone, '%') AND updated_at > %s",
			$now,
			$phone,
			current_datetime()->modify( '-48 hours' )->format( 'Y-m-d H:i:s' )
		)
	);
}

/**
 * Admin menu — WooCommerce > Abandoned Checkouts.
 */
function custom_theme_abandoned_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Abandoned Checkouts', 'custom-theme' ),
		__( 'Abandoned', 'custom-theme' ),
		'manage_woocommerce',
		'ct-abandoned',
		'custom_theme_abandoned_page'
	);
}
add_action( 'admin_menu', 'custom_theme_abandoned_menu' );

/**
 * Most recent ACTIVE order id for a phone within 48h — powers the
 * "Ordered → #id" badge. Cached per phone so a long list does not run
 * a lookup per row.
 *
 * @param string $phone Normalized 11-digit BD phone.
 * @return int Order id, or 0.
 */
function custom_theme_abandoned_recent_order_id( $phone ) {
	if ( '' === $phone || ! function_exists( 'wc_get_orders' ) ) {
		return 0;
	}
	$key    = 'ct_abd_ord_' . $phone;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	$id     = 0;
	$orders = wc_get_orders(
		array(
			'billing_phone' => $phone,
			'limit'         => 5,
			'orderby'       => 'date',
			'order'         => 'DESC',
		)
	);
	$skip   = array( 'cancelled', 'failed', 'trash', 'checkout-draft', 'auto-draft' );
	$cutoff = time() - 48 * HOUR_IN_SECONDS;
	foreach ( $orders as $o ) {
		$created = $o->get_date_created();
		if ( $created && $created->getTimestamp() >= $cutoff && ! in_array( $o->get_status(), $skip, true ) ) {
			$id = (int) $o->get_id();
			break;
		}
	}
	set_transient( $key, $id, 5 * MINUTE_IN_SECONDS );
	return $id;
}

/**
 * Lead-quality badge — how order-shaped the captured data AND its
 * arrival pattern is. Signals only; the merchant still decides whether
 * to call.
 *
 * @param object $row  ct_abandoned row.
 * @param array  $meta Decoded row meta.
 * @param int    $sibs Same-phone pending row count (1 = alone).
 * @return string HTML badge.
 */
function custom_theme_abandoned_lead_score( $row, $meta, $sibs = 1 ) {
	// Forced verdict — same-phone duplicates only arrive via cookie-less
	// parallel posts; no real browser produces them once the lead id is
	// carried. 3+ rows in the window = a burst only a script makes.
	if ( $sibs >= 3 ) {
		return '<span class="ct-lead ct-lead-bad" title="' . esc_attr( sprintf( /* translators: %d: duplicate row count */ __( '%d duplicate submissions within minutes — only scripts post this way', 'custom-theme' ), $sibs ) ) . '">' . esc_html( sprintf( /* translators: %d: duplicate row count */ __( 'Bot? ×%d', 'custom-theme' ), $sibs ) ) . '</span>';
	}
	$score = 0;
	$why   = array();
	$np    = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $row->phone ) : '';
	if ( '' !== $np ) {
		$score += 2;
		$why[]  = __( 'valid mobile', 'custom-theme' );
	} elseif ( strlen( preg_replace( '/\D/', '', (string) $row->phone ) ) >= 6 ) {
		$why[] = __( 'partial mobile', 'custom-theme' );
	} else {
		$score -= 2;
		$why[]  = __( 'no usable mobile', 'custom-theme' );
	}
	$alen = function_exists( 'mb_strlen' )
		? mb_strlen( preg_replace( '/\s+/u', '', (string) $row->address ) )
		: strlen( preg_replace( '/\s+/u', '', (string) $row->address ) );
	if ( $alen >= 15 ) {
		$score += 2;
		$why[]  = __( 'full address', 'custom-theme' );
	} elseif ( $alen > 0 ) {
		$why[] = __( 'short address', 'custom-theme' );
	} else {
		$why[] = __( 'no address', 'custom-theme' );
	}
	if ( function_exists( 'custom_theme_guard_junk' ) && custom_theme_guard_junk( (string) $row->name, (string) $row->phone ) ) {
		$score -= 3;
		$why[]  = __( 'junk pattern', 'custom-theme' );
	}
	if ( preg_match( '/(.)\1{3,}/u', (string) $row->name ) ) {
		$score -= 1;
		$why[]  = __( 'repeated letters', 'custom-theme' );
	}
	if ( $sibs > 1 ) {
		$score -= 2;
		/* translators: %d: duplicate row count */
		$why[] = sprintf( __( '×%d duplicate rows', 'custom-theme' ), $sibs );
	}
	// Direct-POST scripts persist nothing — every capture lands under a
	// fresh WC session key ('t_…'); real browsers post the localStorage
	// lead id (32-char alnum).
	if ( 0 === strpos( (string) $row->session_key, 't_' ) ) {
		$score -= 1;
		$why[]  = __( 'no stable browser id', 'custom-theme' );
	}
	// Quick-order captures from our JS always post product_id →
	// meta.items. Empty here means something hit the endpoint raw.
	if ( 'quick_order' === $row->source && empty( $meta['items'] ) ) {
		$score -= 2;
		$why[]  = __( 'posted without product data', 'custom-theme' );
	}
	$hist = isset( $meta['history'] ) && is_array( $meta['history'] ) ? $meta['history'] : array();
	if ( count( $hist ) > 1 ) {
		$score += 1;
		$why[]  = __( 'corrected while typing', 'custom-theme' );
	}
	if ( ! empty( $meta['fill_ms'] ) ) {
		if ( (int) $meta['fill_ms'] >= 4000 ) {
			$score += 1;
			/* translators: %d: seconds spent filling the form */
			$why[] = sprintf( __( 'typed over %ds', 'custom-theme' ), (int) round( (int) $meta['fill_ms'] / 1000 ) );
		} else {
			$score -= 1;
			$why[]  = __( 'filled in under 4s', 'custom-theme' );
		}
	}
	if ( $score >= 3 ) {
		$cls = 'ct-lead-good';
		$lbl = __( 'Likely real', 'custom-theme' );
	} elseif ( $score >= 0 ) {
		$cls = 'ct-lead-mid';
		$lbl = __( 'Weak', 'custom-theme' );
	} else {
		$cls = 'ct-lead-bad';
		$lbl = __( 'Junk?', 'custom-theme' );
	}
	return '<span class="ct-lead ' . esc_attr( $cls ) . '" title="' . esc_attr( implode( '; ', $why ) ) . '">' . esc_html( $lbl ) . '</span>';
}

/**
 * Badge styles for the lead-check column — this admin page only.
 */
function custom_theme_abandoned_admin_css() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'woocommerce_page_ct-abandoned' !== $screen->id ) {
		return;
	}
	echo '<style>.ct-lead{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600}.ct-lead-good{background:#e6f4ea;color:#137333}.ct-lead-mid{background:#fef7e0;color:#b06000}.ct-lead-bad{background:#fce8e6;color:#c5221f}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'admin_head', 'custom_theme_abandoned_admin_css' );

/**
 * Admin list page — pending captures, newest first.
 */
function custom_theme_abandoned_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	global $wpdb;
	$table = custom_theme_abandoned_table();
	$rows  = $wpdb->get_results( "SELECT * FROM $table WHERE status = 'pending' ORDER BY updated_at DESC LIMIT 200" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	// One lead per phone — bot floods race parallel posts past the
	// capture-time dedup, so collapse same-phone siblings into the
	// freshest row. Longest field wins: progressively typed data is
	// most complete last. ct_sibs carries the group size to the badge.
	$groups = array();
	foreach ( $rows as $r ) {
		$np = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $r->phone ) : '';
		$k  = '' !== $np ? 'p:' . $np : 'r:' . $r->id;
		if ( ! isset( $groups[ $k ] ) ) {
			$groups[ $k ] = array();
		}
		$groups[ $k ][] = $r;
	}
	$rows = array();
	foreach ( $groups as $grp ) {
		$keep = $grp[0];
		$keep->ct_sibs = count( $grp );
		foreach ( array_slice( $grp, 1 ) as $g ) {
			$keep->attempts += (int) $g->attempts;
			foreach ( array( 'name', 'phone', 'email', 'address' ) as $f ) {
				if ( strlen( (string) $g->$f ) > strlen( (string) $keep->$f ) ) {
					$keep->$f = $g->$f;
				}
			}
		}
		$rows[] = $keep;
	}
	$csv   = wp_nonce_url( admin_url( 'admin-post.php?action=ct_export_abandoned' ), 'ct_export_abandoned' );
	$msg   = isset( $_GET['ct_msg'] ) ? sanitize_key( $_GET['ct_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$oid   = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cour  = function_exists( 'custom_theme_courier_providers' ) && custom_theme_courier_providers();
	$stats = function_exists( 'ct_order_status_list' ) ? ct_order_status_list() : array();
	$cols  = 11 + ( $cour ? 1 : 0 );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Abandoned Checkouts', 'custom-theme' ); ?></h1>
		<a href="<?php echo esc_url( $csv ); ?>" class="page-title-action"><?php esc_html_e( 'Export CSV', 'custom-theme' ); ?></a>
		<hr class="wp-header-end">
		<p><?php esc_html_e( 'Customers who typed details but never placed the order. Call them back to convert.', 'custom-theme' ); ?></p>
		<p class="description"><?php esc_html_e( 'Choosing a lead status files the lead into WooCommerce → Orders under that status — a real order is created when none exists yet.', 'custom-theme' ); ?></p>
		<?php if ( 'converted' === $msg && $oid ) : ?>
			<?php
			$cord = function_exists( 'wc_get_order' ) ? wc_get_order( $oid ) : null;
			$clbl = $cord && function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $cord->get_status() ) : __( 'Processing', 'custom-theme' );
			?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				printf(
					/* translators: 1: order status label, 2: order edit link */
					esc_html__( 'Order created under “%1$s”: %2$s', 'custom-theme' ),
					'<strong>' . esc_html( $clbl ) . '</strong>',
					'<a href="' . esc_url( admin_url( 'post.php?post=' . $oid . '&action=edit' ) ) . '">#' . esc_html( (string) $oid ) . '</a>'
				);
				?>
			</p></div>
		<?php elseif ( 'ordersync' === $msg && $oid ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				printf(
					/* translators: %s: order edit link */
					esc_html__( 'Lead status applied to the existing order: %s', 'custom-theme' ),
					'<a href="' . esc_url( admin_url( 'post.php?post=' . $oid . '&action=edit' ) ) . '">#' . esc_html( (string) $oid ) . '</a>'
				);
				?>
			</p></div>
		<?php elseif ( 'ordercreated' === $msg && $oid ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				printf(
					/* translators: %s: order edit link */
					esc_html__( 'Lead filed as a new order under that status: %s — it left this list and now lives in WooCommerce → Orders.', 'custom-theme' ),
					'<a href="' . esc_url( admin_url( 'post.php?post=' . $oid . '&action=edit' ) ) . '">#' . esc_html( (string) $oid ) . '</a>'
				);
				?>
			</p></div>
		<?php elseif ( 'noitems' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'That lead has no usable product data (captured before this feature or product deleted). Create the order manually.', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'error' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Could not create the order — check the lead and try again.', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'statused' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Lead status updated.', 'custom-theme' ); ?></p></div>
		<?php endif; ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Updated', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Name', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Email', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Address', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Items', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Total', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Source', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Lead check', 'custom-theme' ); ?></th>
					<?php if ( $cour ) : ?>
						<th><?php esc_html_e( 'Delivery record', 'custom-theme' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'Lead status', 'custom-theme' ); ?></th>
					<th><?php esc_html_e( 'Action', 'custom-theme' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="<?php echo (int) $cols; ?>"><?php esc_html_e( 'No abandoned checkouts yet.', 'custom-theme' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rows as $r ) : ?>
					<?php
					$ameta       = json_decode( (string) $r->meta, true );
					$ameta       = is_array( $ameta ) ? $ameta : array();
					$can_convert = ! empty( $ameta['items'] );
					$lead_status = isset( $ameta['lead_status'] ) ? (string) $ameta['lead_status'] : '';
					$hist        = isset( $ameta['history'] ) && is_array( $ameta['history'] ) ? $ameta['history'] : array();
					// The last history entry describes the current row —
					// the earlier ones are the retry trail to review.
					$prev = array_slice( $hist, 0, max( 0, count( $hist ) - 1 ) );
					$att  = isset( $r->attempts ) ? (int) $r->attempts : 1;
					// A pending row whose phone already has a real recent
					// order is a converted lead the status flag missed —
					// show it, never offer a second order.
					$np_row  = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $r->phone ) : '';
					$oid_hit = '' !== $np_row ? custom_theme_abandoned_recent_order_id( $np_row ) : 0;
					$forced_bot = isset( $r->ct_sibs ) && (int) $r->ct_sibs >= 3;
					?>
					<tr>
						<td><?php echo esc_html( $r->updated_at ); ?></td>
						<td><strong><?php echo esc_html( $r->name ); ?></strong>
							<?php if ( ! empty( $r->ct_sibs ) && (int) $r->ct_sibs > 1 ) : ?>
								<br><span class="description"><?php printf( esc_html__( '×%d duplicates merged', 'custom-theme' ), (int) $r->ct_sibs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<?php endif; ?>
						</td>
						<td>
							<a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', $r->phone ) ); ?>"><?php echo esc_html( $r->phone ); ?></a>
							<?php if ( $att > 1 ) : ?>
								<br><span class="description"><strong><?php echo esc_html( sprintf( /* translators: %d: attempt count */ __( '×%d attempts', 'custom-theme' ), $att ) ); ?></strong></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $r->email ); ?></td>
						<td>
							<?php echo esc_html( $r->address ); ?>
							<?php if ( $prev ) : ?>
								<div class="description" style="margin-top:4px;">
									<?php esc_html_e( 'Earlier tries:', 'custom-theme' ); ?>
									<?php foreach ( $prev as $h ) : ?>
										<br>&middot; <?php echo esc_html( trim( ( isset( $h['name'] ) ? $h['name'] : '' ) . ' — ' . ( isset( $h['address'] ) ? $h['address'] : '' ), " \t\n\r\0\x0B—" ) ); ?>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $r->items ); ?></td>
						<td><?php echo esc_html( $r->total ); ?></td>
						<td><?php echo esc_html( 'quick_order' === $r->source ? __( 'Quick Order', 'custom-theme' ) : __( 'Checkout', 'custom-theme' ) ); ?></td>
						<td>
						<?php
						if ( $oid_hit ) {
							$ord = function_exists( 'wc_get_order' ) ? wc_get_order( $oid_hit ) : null;
							$lnk = $ord ? $ord->get_edit_order_url() : admin_url( 'post.php?post=' . $oid_hit . '&action=edit' );
							echo '<a class="ct-lead ct-lead-good" href="' . esc_url( $lnk ) . '" title="' . esc_attr__( 'This phone already has a recent order — verify before calling', 'custom-theme' ) . '">' . esc_html( sprintf( /* translators: %d: order id */ __( 'Ordered → #%d', 'custom-theme' ), $oid_hit ) ) . '</a>';
						} else {
							echo custom_theme_abandoned_lead_score( $r, $ameta, isset( $r->ct_sibs ) ? (int) $r->ct_sibs : 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
						</td>
						<?php if ( $cour ) : ?>
							<td>
							<?php
							$np = custom_theme_courier_normalize_phone( $r->phone );
							if ( '' === $np ) {
								echo '<span class="ct-cour ct-cour-none">&mdash;</span>';
							} else {
								$cached = get_transient( 'ct_cour_' . $np );
								if ( is_array( $cached ) ) {
									echo custom_theme_courier_badge( array_merge( array( 'ok' => true, 'phone' => $np ), $cached ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								} else {
									echo '<button type="button" class="button button-small ct-cour-btn" data-phone="' . esc_attr( $np ) . '">' . esc_html__( 'Check', 'custom-theme' ) . '</button>';
								}
							}
							?>
							</td>
						<?php endif; ?>
						<td>
						<?php if ( $stats ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="ct_lead_status">
								<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
								<?php wp_nonce_field( 'ct_lead_status_' . (int) $r->id ); ?>
								<select name="lead_status" onchange="this.form.submit();">
									<option value="">&mdash;</option>
									<?php foreach ( $stats as $slug => $st ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $lead_status, $slug ); ?>><?php echo esc_html( $st['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<noscript><button type="submit" class="button button-small"><?php esc_html_e( 'Set', 'custom-theme' ); ?></button></noscript>
							</form>
						<?php else : ?>
							<span class="description">&mdash;</span>
						<?php endif; ?>
						</td>
						<td>
						<?php if ( $oid_hit ) : ?>
							<span class="description"><?php esc_html_e( 'Already ordered', 'custom-theme' ); ?></span>
						<?php elseif ( $forced_bot ) : ?>
							<span class="description"><?php esc_html_e( 'Bot cluster', 'custom-theme' ); ?></span>
						<?php elseif ( $can_convert ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Create a Processing order for this lead?', 'custom-theme' ) ); ?>');">
								<input type="hidden" name="action" value="ct_abandoned_order">
								<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
								<?php wp_nonce_field( 'ct_abandoned_order_' . (int) $r->id ); ?>
								<button type="submit" class="button button-small button-primary"><?php esc_html_e( 'Send to Processing', 'custom-theme' ); ?></button>
							</form>
						<?php else : ?>
							<span class="description"><?php esc_html_e( 'No product data', 'custom-theme' ); ?></span>
						<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Build a real WC order from a captured lead row — shared by
 * "Send to Processing" and the lead-status auto-file. Carries the lead's
 * items, address, delivery zone, COD method and ad attribution; the
 * caller decides the final status, tracking hold and row outcome.
 *
 * @param object $row  ct_abandoned row.
 * @param array  $meta Decoded row meta.
 * @return WC_Order|null Order ready for a status, or null when the lead
 *                       has no purchasable product data.
 */
function custom_theme_abandoned_build_order( $row, $meta ) {
	if ( ! function_exists( 'wc_create_order' ) ) {
		return null;
	}
	$lines = array();
	foreach ( isset( $meta['items'] ) && is_array( $meta['items'] ) ? $meta['items'] : array() as $it ) {
		$vid = isset( $it['vid'] ) ? absint( $it['vid'] ) : 0;
		$pid = isset( $it['pid'] ) ? absint( $it['pid'] ) : 0;
		$qty = isset( $it['qty'] ) ? max( 1, absint( $it['qty'] ) ) : 1;
		$p   = wc_get_product( $vid ? $vid : $pid );
		if ( $p && $p->is_purchasable() ) {
			$lines[] = array( $p, $qty );
		}
	}
	if ( ! $lines ) {
		return null;
	}

	$order = wc_create_order();
	foreach ( $lines as $l ) {
		$order->add_product( $l[0], $l[1] );
	}
	$addr = array(
		'first_name' => (string) $row->name,
		'phone'      => (string) $row->phone,
		'email'      => (string) $row->email,
		'address_1'  => (string) $row->address,
		'country'    => 'BD',
	);
	$order->set_address( $addr, 'billing' );
	$order->set_address( $addr, 'shipping' );

	// Recovered quick orders keep their chosen delivery zone as a real
	// shipping line — same construction as the QO handler.
	if ( ! empty( $meta['dc'] ) && function_exists( 'custom_theme_qo_delivery_options' ) ) {
		$dc_opts = custom_theme_qo_delivery_options();
		if ( isset( $dc_opts[ $meta['dc'] ] ) ) {
			$ship = new WC_Order_Item_Shipping();
			$ship->set_method_title(
				sprintf(
					'%s (%s)',
					get_theme_mod( 'mironebd_qo_dc_label', __( 'Delivery charge', 'custom-theme' ) ),
					$dc_opts[ $meta['dc'] ]['label']
				)
			);
			$ship->set_method_id( 'flat_rate' );
			$ship->set_total( (string) $dc_opts[ $meta['dc'] ]['amount'] );
			$order->add_item( $ship );
		}
	}

	$gateways = WC()->payment_gateways->get_available_payment_gateways();
	if ( isset( $gateways['cod'] ) ) {
		$order->set_payment_method( $gateways['cod'] );
	} else {
		$order->set_payment_method_title( __( 'Cash on Delivery (Recovered)', 'custom-theme' ) );
	}
	$order->update_meta_data( '_order_source', 'recovered' );

	// Attribution the lead carried — same order-meta keys a live checkout
	// writes, so the admin block and the CAPI Purchase pick them up.
	if ( ! empty( $meta['utm'] ) && is_array( $meta['utm'] ) ) {
		foreach ( $meta['utm'] as $k => $v ) {
			$order->update_meta_data( '_' . sanitize_key( $k ), sanitize_text_field( $v ) );
		}
	}
	foreach ( array( 'fbp', 'fbc' ) as $k ) {
		if ( ! empty( $meta[ $k ] ) ) {
			$order->update_meta_data( '_' . $k, $meta[ $k ] );
		}
	}
	$order->add_order_note(
		sprintf(
			/* translators: %d: abandoned row id */
			__( 'Created from abandoned checkout lead #%d.', 'custom-theme' ),
			(int) $row->id
		)
	);
	$order->calculate_totals();
	return $order;
}

/**
 * "Send to Processing" — convert a recovered lead into a real WC order.
 * Fires woocommerce_checkout_order_processed like a true checkout, so the
 * Purchase event (theme CAPI or a tracking plugin) attributes the recovery
 * and ads optimization counts the conversion.
 */
function custom_theme_abandoned_to_order() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_create_order' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}
	$id       = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$redirect = admin_url( 'admin.php?page=ct-abandoned' );
	if ( ! $id || ! check_admin_referer( 'ct_abandoned_order_' . $id ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}

	global $wpdb;
	$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( 'SELECT * FROM ' . custom_theme_abandoned_table() . " WHERE id = %d AND status = 'pending'", $id )
	);
	$meta  = $row ? json_decode( (string) $row->meta, true ) : null;
	$order = $row && is_array( $meta ) ? custom_theme_abandoned_build_order( $row, $meta ) : null;
	if ( ! $order ) {
		wp_safe_redirect( add_query_arg( 'ct_msg', 'noitems', $redirect ) );
		exit;
	}

	// A lead already bucketed by its dropdown converts into that bucket —
	// the same custom order status the bulk-messaging flow filters on.
	$stats       = function_exists( 'ct_order_status_list' ) ? ct_order_status_list() : array();
	$lead_status = isset( $meta['lead_status'] ) && isset( $stats[ $meta['lead_status'] ] ) ? $meta['lead_status'] : '';
	$order->update_status( '' !== $lead_status ? $lead_status : 'processing', __( 'Recovered from abandoned checkout', 'custom-theme' ) );

	// The real checkout hook — tracking (CAPI Purchase), emails and any
	// attached pipeline all treat this like a customer-placed order.
	do_action( 'woocommerce_checkout_order_processed', $order->get_id(), array(), $order );

	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		custom_theme_abandoned_table(),
		array(
			'status'     => 'converted',
			'updated_at' => current_time( 'mysql' ),
			'meta'       => wp_json_encode( array_merge( $meta, array( 'order_id' => $order->get_id() ) ) ),
		),
		array( 'id' => (int) $id ),
		array( '%s', '%s', '%s' ),
		array( '%d' )
	);

	wp_safe_redirect( add_query_arg( array( 'ct_msg' => 'converted', 'order' => $order->get_id() ), $redirect ) );
	exit;
}
add_action( 'admin_post_ct_abandoned_order', 'custom_theme_abandoned_to_order' );

/**
 * Per-row lead status — reuses the merchant's custom order-status list
 * (follow up, phone call done, …). The slug is stored in
 * meta.lead_status AND filed into WooCommerce → Orders: a linked or
 * recovered order moves to wc-{slug}, otherwise a real order is created
 * under it, so the bulk-messaging flow (which reads orders by status)
 * sees the lead. A customer's own checkout/quick-order rows and
 * completed/refunded orders are never re-bucketed; clearing the
 * dropdown only untags the lead — orders are never deleted.
 */
function custom_theme_abandoned_lead_status() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}
	$id       = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$redirect = admin_url( 'admin.php?page=ct-abandoned' );
	if ( ! $id || ! check_admin_referer( 'ct_lead_status_' . $id ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}
	$ls      = isset( $_POST['lead_status'] ) ? sanitize_title( wp_unslash( $_POST['lead_status'] ) ) : '';
	$allowed = function_exists( 'ct_order_status_list' ) ? array_keys( ct_order_status_list() ) : array();
	if ( '' !== $ls && ! in_array( $ls, $allowed, true ) ) {
		wp_safe_redirect( $redirect );
		exit;
	}
	global $wpdb;
	$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( 'SELECT * FROM ' . custom_theme_abandoned_table() . ' WHERE id = %d', $id )
	);
	if ( ! $row ) {
		wp_safe_redirect( add_query_arg( 'ct_msg', 'statused', $redirect ) );
		exit;
	}
	$meta = json_decode( (string) $row->meta, true );
	$meta = is_array( $meta ) ? $meta : array();
	if ( '' === $ls ) {
		unset( $meta['lead_status'] );
	} else {
		$meta['lead_status'] = $ls;
	}
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		custom_theme_abandoned_table(),
		array( 'meta' => wp_json_encode( $meta ) ),
		array( 'id' => $id ),
		array( '%s' ),
		array( '%d' )
	);

	$msg = 'statused';
	$oid = 0;
	if ( '' !== $ls && function_exists( 'wc_get_order' ) ) {
		$ord     = ! empty( $meta['order_id'] ) ? wc_get_order( absint( $meta['order_id'] ) ) : null;
		$np      = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $row->phone ) : '';
		$blocked = false;
		if ( ! $ord && '' !== $np ) {
			$hit_id = custom_theme_abandoned_recent_order_id( $np );
			$hit    = $hit_id ? wc_get_order( $hit_id ) : null;
			if ( $hit && 'recovered' === (string) $hit->get_meta( '_order_source' ) ) {
				$ord = $hit;
			} elseif ( $hit ) {
				// The phone already owns a real checkout/QO order — never
				// hijack its status and never mint a duplicate beside it.
				$blocked = true;
			}
		}
		if ( $ord && ! in_array( $ord->get_status(), array( 'completed', 'refunded', 'trash' ), true ) ) {
			if ( $ord->get_status() !== $ls ) {
				$ord->update_status(
					$ls,
					sprintf(
						/* translators: %d: abandoned row id */
						__( 'Status set from abandoned lead #%d.', 'custom-theme' ),
						(int) $id
					)
				);
			}
			$msg = 'ordersync';
			$oid = (int) $ord->get_id();
		} elseif ( ! $ord && ! $blocked ) {
			$order = custom_theme_abandoned_build_order( $row, $meta );
			if ( $order ) {
				// A lead bucket is a merchant workflow state, not a
				// confirmed purchase — hold the CAPI event so Meta never
				// trains on an unverified callback. The deterministic
				// event ID still lands for a later verified push.
				$order->update_meta_data( '_ct_purchase_hold', 'lead_status' );
				$order->update_status( $ls, __( 'Filed from abandoned lead', 'custom-theme' ) );
				do_action( 'woocommerce_checkout_order_processed', $order->get_id(), array(), $order );
				$meta['order_id'] = $order->get_id();
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					custom_theme_abandoned_table(),
					array(
						'status'     => 'converted',
						'updated_at' => current_time( 'mysql' ),
						'meta'       => wp_json_encode( $meta ),
					),
					array( 'id' => (int) $id ),
					array( '%s', '%s', '%s' ),
					array( '%d' )
				);
				// Pin the phone→order lookup so the next status change on
				// this number re-buckets THIS order instead of minting a
				// duplicate inside the 5-minute cache window.
				if ( '' !== $np ) {
					set_transient( 'ct_abd_ord_' . $np, (int) $order->get_id(), 5 * MINUTE_IN_SECONDS );
				}
				$msg = 'ordercreated';
				$oid = (int) $order->get_id();
			}
		}
	}
	wp_safe_redirect( add_query_arg( array( 'ct_msg' => $msg, 'order' => $oid ), $redirect ) );
	exit;
}
add_action( 'admin_post_ct_lead_status', 'custom_theme_abandoned_lead_status' );

/**
 * CSV export for the callback list.
 */
function custom_theme_abandoned_export() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'denied' );
	}
	check_admin_referer( 'ct_export_abandoned' );
	global $wpdb;
	$table = custom_theme_abandoned_table();
	$rows  = $wpdb->get_results( "SELECT * FROM $table WHERE status = 'pending' ORDER BY updated_at DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=abandoned-checkouts.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'updated_at', 'name', 'phone', 'email', 'address', 'items', 'total', 'source' ) );
	foreach ( $rows as $r ) {
		fputcsv(
			$out,
			array( $r['updated_at'], $r['name'], $r['phone'], $r['email'], $r['address'], $r['items'], $r['total'], $r['source'] )
		);
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_ct_export_abandoned', 'custom_theme_abandoned_export' );

/**
 * Daily purge — converted rows after 2 days, stale pending after 30 days.
 */
function custom_theme_abandoned_schedule() {
	if ( ! wp_next_scheduled( 'ct_abandoned_purge' ) ) {
		wp_schedule_event( time(), 'daily', 'ct_abandoned_purge' );
	}
}
add_action( 'after_switch_theme', 'custom_theme_abandoned_schedule' );

function custom_theme_abandoned_unschedule() {
	wp_clear_scheduled_hook( 'ct_abandoned_purge' );
}
add_action( 'switch_theme', 'custom_theme_abandoned_unschedule' );

function custom_theme_abandoned_purge() {
	global $wpdb;
	$table = custom_theme_abandoned_table();
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"DELETE FROM $table
		 WHERE (status = 'converted' AND updated_at < DATE_SUB(NOW(), INTERVAL 2 DAY))
			OR (status = 'pending' AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY))"
	);
}
add_action( 'ct_abandoned_purge', 'custom_theme_abandoned_purge' );
