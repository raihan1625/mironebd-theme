<?php
/**
 * Courier Risk Check — delivery success ratio for a BD phone number,
 * pulled from courier APIs. Helps the merchant decide whether to confirm
 * a COD order before shipping it.
 *
 * Provider-pluggable: Steadfast ships first (official /fraud_check API,
 * merchant api_key + secret_key from Customizer). Other couriers can be
 * added later through the custom_theme_courier_providers filter without
 * touching the admin surfaces.
 *
 * Results cache per phone in a transient — first view hits the API once,
 * every repeat view is instant and rate-limit friendly.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize a BD phone to 01XXXXXXXXX — accepts 8801…, +8801…, spaces,
 * dashes. Returns '' when not a valid BD mobile.
 *
 * @param string $phone Raw phone.
 * @return string
 */
function custom_theme_courier_normalize_phone( $phone ) {
	$p = preg_replace( '/\D+/', '', (string) $phone );
	if ( 0 === strpos( $p, '880' ) ) {
		$p = '0' . substr( $p, 3 );
	}
	return preg_match( '/^01[3-9][0-9]{8}$/', $p ) ? $p : '';
}

/**
 * Registered courier providers — slug => callable( $phone ): array|false.
 * Filterable so a second courier can plug in later.
 *
 * @return array
 */
function custom_theme_courier_providers() {
	$providers = array();
	if ( '' !== trim( (string) get_theme_mod( 'mironebd_courier_steadfast_key', '' ) )
		&& '' !== trim( (string) get_theme_mod( 'mironebd_courier_steadfast_secret', '' ) ) ) {
		$providers['steadfast'] = 'custom_theme_courier_steadfast_check';
	}
	return apply_filters( 'custom_theme_courier_providers', $providers );
}

/**
 * Raw-response debug log for the current request — one entry per endpoint
 * hit. Filled during provider calls, read only when the tool page asks for
 * diagnostics (admin + nonce gated).
 *
 * @param array|null $entry Log line to append, or null to just read.
 * @return array
 */
function custom_theme_courier_debug( $entry = null ) {
	static $log = array();
	if ( null !== $entry ) {
		$log[] = $entry;
	}
	return $log;
}

/**
 * Truncate a raw API body for the diagnostic panel.
 *
 * @param string $body Response body.
 * @return string
 */
function custom_theme_courier_trim( $body ) {
	$body = (string) $body;
	return function_exists( 'mb_substr' ) ? mb_substr( $body, 0, 800 ) : substr( $body, 0, 800 );
}

/**
 * Ratio fields may arrive as a fraction (0.85) or a percent (85) —
 * normalize to a whole percent.
 *
 * @param mixed $v Numeric ratio.
 * @return int
 */
function custom_theme_courier_pct( $v ) {
	$f = (float) $v;
	if ( $f >= 0 && $f <= 1 ) {
		$f *= 100;
	}
	return (int) round( $f );
}

/**
 * Steadfast GET helper — returns { code, body, json } and never throws.
 *
 * @param string $endpoint Path under /api/v1/.
 * @return array
 */
function custom_theme_courier_steadfast_get( $endpoint ) {
	$resp = wp_remote_get(
		'https://portal.packzy.com/api/v1/' . ltrim( $endpoint, '/' ),
		array(
			'timeout' => 8,
			'headers' => array(
				'Api-Key'    => trim( (string) get_theme_mod( 'mironebd_courier_steadfast_key', '' ) ),
				'Secret-Key' => trim( (string) get_theme_mod( 'mironebd_courier_steadfast_secret', '' ) ),
			),
		)
	);
	if ( is_wp_error( $resp ) ) {
		return array( 'code' => 0, 'body' => $resp->get_error_message(), 'json' => null );
	}
	$body = (string) wp_remote_retrieve_body( $resp );
	return array(
		'code' => (int) wp_remote_retrieve_response_code( $resp ),
		'body' => $body,
		'json' => json_decode( $body, true ),
	);
}

/**
 * Parse the classic fraud_check payload — delivered/cancelled counts, or
 * a ratio-only shape. Returns the shared result array; an "empty" result
 * (0/0/null) means either no record or an unrecognized field layout.
 *
 * @param array $body Decoded JSON.
 * @return array
 */
function custom_theme_courier_steadfast_parse( $body ) {
	$d = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : $body;

	// Field names have varied across API versions — scan the known set.
	$del = null;
	$can = null;
	foreach ( array( 'total_delivered', 'delivered', 'success_parcels', 'total_success', 'success', 'success_count' ) as $k ) {
		if ( isset( $d[ $k ] ) && is_numeric( $d[ $k ] ) ) {
			$del = (int) $d[ $k ];
			break;
		}
	}
	foreach ( array( 'total_cancelled', 'total_canceled', 'cancelled', 'canceled', 'cancel_parcels', 'cancelled_parcels', 'cancel_count', 'returned' ) as $k ) {
		if ( isset( $d[ $k ] ) && is_numeric( $d[ $k ] ) ) {
			$can = (int) $d[ $k ];
			break;
		}
	}
	if ( null === $del && null === $can ) {
		// Ratio-only responses.
		foreach ( array( 'delivery_ratio', 'success_ratio', 'ratio' ) as $k ) {
			if ( isset( $d[ $k ] ) && is_numeric( $d[ $k ] ) ) {
				$total = 0;
				foreach ( array( 'total_parcels', 'total', 'total_orders' ) as $tk ) {
					if ( isset( $d[ $tk ] ) && is_numeric( $d[ $tk ] ) ) {
						$total = (int) $d[ $tk ];
						break;
					}
				}
				return array( 'delivered' => -1, 'cancelled' => -1, 'total' => $total, 'ratio' => custom_theme_courier_pct( $d[ $k ] ) );
			}
		}
		return array( 'delivered' => 0, 'cancelled' => 0, 'total' => 0, 'ratio' => null ); // no record
	}
	$del   = max( 0, (int) $del );
	$can   = max( 0, (int) $can );
	$total = $del + $can;
	return array(
		'delivered' => $del,
		'cancelled' => $can,
		'total'     => $total,
		'ratio'     => $total ? (int) round( $del * 100 / $total ) : null,
	);
}

/**
 * Parse the score endpoint payload — delivery_ratio / cancellation_ratio /
 * volume_band. Returns a result array or null when nothing useful is there.
 *
 * @param array $body Decoded JSON.
 * @return array|null
 */
function custom_theme_courier_steadfast_parse_score( $body ) {
	$d     = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : $body;
	$ratio = null;
	foreach ( array( 'delivery_ratio', 'success_ratio', 'ratio', 'score' ) as $k ) {
		if ( isset( $d[ $k ] ) && is_numeric( $d[ $k ] ) ) {
			$ratio = custom_theme_courier_pct( $d[ $k ] );
			break;
		}
	}
	if ( null === $ratio ) {
		return null;
	}
	$out = array( 'delivered' => -1, 'cancelled' => -1, 'total' => 0, 'ratio' => $ratio );
	foreach ( array( 'total_parcels', 'total_deliveries', 'total_reports', 'total' ) as $k ) {
		if ( isset( $d[ $k ] ) && is_numeric( $d[ $k ] ) ) {
			$out['total'] = (int) $d[ $k ];
			break;
		}
	}
	return $out;
}

/**
 * Steadfast official API — GET /fraud_check/{phone} with the merchant's
 * Api-Key/Secret-Key headers. When the classic endpoint answers but yields
 * nothing parseable, the richer /fraud_check/score/{phone} endpoint is
 * tried once before giving up.
 *
 * @param string $phone Normalized 01XXXXXXXXX.
 * @return array|false
 */
function custom_theme_courier_steadfast_check( $phone ) {
	$r = custom_theme_courier_steadfast_get( 'fraud_check/' . rawurlencode( $phone ) );
	if ( 200 !== $r['code'] || ! is_array( $r['json'] ) ) {
		custom_theme_courier_debug( array( 'endpoint' => 'fraud_check', 'code' => $r['code'], 'parsed' => false, 'body' => custom_theme_courier_trim( $r['body'] ) ) );
		return false;
	}
	$res   = custom_theme_courier_steadfast_parse( $r['json'] );
	$empty = 0 === $res['total'] && null === $res['ratio'];
	custom_theme_courier_debug( array( 'endpoint' => 'fraud_check', 'code' => 200, 'parsed' => ! $empty, 'body' => custom_theme_courier_trim( $r['body'] ) ) );
	if ( ! $empty ) {
		return $res;
	}

	// Classic gave an empty/unrecognized shape — try the score endpoint once.
	$s = custom_theme_courier_steadfast_get( 'fraud_check/score/' . rawurlencode( $phone ) );
	if ( 200 !== $s['code'] || ! is_array( $s['json'] ) ) {
		custom_theme_courier_debug( array( 'endpoint' => 'fraud_check/score', 'code' => $s['code'], 'parsed' => false, 'body' => custom_theme_courier_trim( $s['body'] ) ) );
		return $res;
	}
	$score = custom_theme_courier_steadfast_parse_score( $s['json'] );
	custom_theme_courier_debug( array( 'endpoint' => 'fraud_check/score', 'code' => 200, 'parsed' => null !== $score, 'body' => custom_theme_courier_trim( $s['body'] ) ) );
	return null !== $score ? $score : $res;
}

/**
 * Check a phone's delivery record — transient-cached, then the first
 * configured provider that answers. Never throws.
 *
 * @param string $phone Any format BD mobile.
 * @param bool   $fresh Skip the cache (manual "check again").
 * @return array { ok, phone, provider, delivered, cancelled, total, ratio, error }
 */
function custom_theme_courier_check_phone( $phone, $fresh = false ) {
	$out = array( 'ok' => false, 'phone' => '', 'provider' => '', 'delivered' => 0, 'cancelled' => 0, 'total' => 0, 'ratio' => null, 'error' => '' );
	$p   = custom_theme_courier_normalize_phone( $phone );
	if ( '' === $p ) {
		$out['error'] = __( 'Not a valid BD mobile number.', 'custom-theme' );
		return $out;
	}
	$out['phone'] = $p;
	$hours        = max( 1, absint( get_theme_mod( 'mironebd_courier_cache_hours', 24 ) ) );
	$key          = 'ct_cour_' . $p;
	if ( ! $fresh ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return array_merge( $out, $cached, array( 'ok' => true ) );
		}
	}
	foreach ( custom_theme_courier_providers() as $slug => $fn ) {
		if ( ! is_callable( $fn ) ) {
			continue;
		}
		$r = call_user_func( $fn, $p );
		if ( false === $r ) {
			continue;
		}
		$data = array_merge( array( 'provider' => $slug ), $r );
		set_transient( $key, $data, $hours * HOUR_IN_SECONDS );
		return array_merge( $out, $data, array( 'ok' => true ) );
	}
	$out['error'] = custom_theme_courier_providers()
		? __( 'Courier API did not respond — try again later.', 'custom-theme' )
		: __( 'No courier API key configured (Customize > Courier Check).', 'custom-theme' );
	return $out;
}

/**
 * Admin AJAX — courier check for order screens and the tool page.
 * Admin-side nonce is fine here: wp-admin is never LiteSpeed-cached.
 */
function custom_theme_courier_check_ajax() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'ct_courier_check', 'nonce', false ) ) {
		wp_send_json_error( array( 'error' => __( 'Permission denied.', 'custom-theme' ) ) );
	}
	$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$fresh = ! empty( $_POST['fresh'] );
	$diag  = ! empty( $_POST['diag'] );
	$res   = custom_theme_courier_check_phone( $phone, $fresh || $diag );
	if ( $diag ) {
		$res['diag'] = custom_theme_courier_debug();
	}
	wp_send_json_success( $res );
}
add_action( 'wp_ajax_ct_courier_check', 'custom_theme_courier_check_ajax' );

/**
 * HTML badge for a check result — used by the column, metabox and tool.
 *
 * @param array $r Result from custom_theme_courier_check_phone().
 * @return string
 */
function custom_theme_courier_badge( $r ) {
	if ( empty( $r['ok'] ) ) {
		$msg = ! empty( $r['error'] ) ? $r['error'] : __( 'No data', 'custom-theme' );
		return '<span class="ct-cour ct-cour-err">' . esc_html( $msg ) . '</span>';
	}
	if ( 0 === (int) $r['total'] && null === $r['ratio'] ) {
		return '<span class="ct-cour ct-cour-none">' . esc_html__( 'No record', 'custom-theme' ) . '</span>';
	}
	$ratio = null === $r['ratio'] ? 0 : (int) $r['ratio'];
	$cls   = $ratio >= 70 ? 'ct-cour-good' : ( $ratio >= 40 ? 'ct-cour-mid' : 'ct-cour-bad' );
	$label = $ratio . '%';
	if ( $r['delivered'] >= 0 ) {
		$label .= ' (' . (int) $r['delivered'] . '/' . (int) $r['total'] . ')';
	}
	return '<span class="ct-cour ' . esc_attr( $cls ) . '" title="' . esc_attr( sprintf( /* translators: %s: courier name */ __( 'via %s', 'custom-theme' ), $r['provider'] ) ) . '">' . esc_html( $label ) . '</span>';
}

/**
 * "Delivery record" column on the orders list — cached results render
 * instantly; uncached numbers get a one-click Check button (AJAX), so a
 * full page of orders never fires 20 API calls at once.
 */
function custom_theme_courier_column( $columns ) {
	if ( ! get_theme_mod( 'mironebd_courier_column', true ) || ! custom_theme_courier_providers() ) {
		return $columns;
	}
	$new = array();
	foreach ( $columns as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'ct_source' === $k ) {
			$new['ct_courier'] = __( 'Delivery record', 'custom-theme' );
		}
	}
	if ( ! isset( $new['ct_courier'] ) ) {
		$new['ct_courier'] = __( 'Delivery record', 'custom-theme' );
	}
	return $new;
}
add_filter( 'manage_edit-shop_order_columns', 'custom_theme_courier_column' );
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'custom_theme_courier_column' );

/**
 * Render the courier cell for one order row.
 */
function custom_theme_courier_column_value( $column, $order ) {
	if ( 'ct_courier' !== $column || ! $order instanceof WC_Order ) {
		return;
	}
	$phone = custom_theme_courier_normalize_phone( $order->get_billing_phone() );
	if ( '' === $phone ) {
		echo '<span class="ct-cour ct-cour-none">&mdash;</span>';
		return;
	}
	$cached = get_transient( 'ct_cour_' . $phone );
	if ( is_array( $cached ) ) {
		echo custom_theme_courier_badge( array_merge( array( 'ok' => true, 'phone' => $phone ), $cached ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}
	echo '<button type="button" class="button button-small ct-cour-btn" data-phone="' . esc_attr( $phone ) . '">' . esc_html__( 'Check', 'custom-theme' ) . '</button>';
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'custom_theme_courier_column_value', 10, 2 );

/**
 * Legacy posts-table variant (post id, not order object).
 */
function custom_theme_courier_column_legacy( $column, $post_id ) {
	custom_theme_courier_column_value( $column, wc_get_order( $post_id ) );
}
add_action( 'manage_shop_order_posts_custom_column', 'custom_theme_courier_column_legacy', 10, 2 );

/**
 * Order-edit metabox — the merchant sees the record while confirming.
 */
function custom_theme_courier_metabox_register() {
	if ( ! custom_theme_courier_providers() ) {
		return;
	}
	add_meta_box(
		'ct_courier_check',
		__( 'Courier Risk Check', 'custom-theme' ),
		'custom_theme_courier_metabox',
		array( 'shop_order', 'woocommerce_page_wc-orders' ),
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'custom_theme_courier_metabox_register' );

/**
 * Metabox body — phone + auto-loading result div.
 *
 * @param WP_Post|WC_Order $post_or_order Screen payload (HPOS passes order).
 */
function custom_theme_courier_metabox( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order
		? $post_or_order
		: wc_get_order( $post_or_order instanceof WP_Post ? $post_or_order->ID : 0 );
	$phone = $order ? custom_theme_courier_normalize_phone( $order->get_billing_phone() ) : '';
	if ( '' === $phone ) {
		echo '<p>' . esc_html__( 'No valid BD mobile on this order.', 'custom-theme' ) . '</p>';
		return;
	}
	echo '<p><strong>' . esc_html( $phone ) . '</strong></p>';
	echo '<div id="ctCourierAuto" data-phone="' . esc_attr( $phone ) . '">' . esc_html__( 'Checking…', 'custom-theme' ) . '</div>';
}

/**
 * Standalone checker — WooCommerce > Courier Check. Any number, on demand.
 */
function custom_theme_courier_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Courier Check', 'custom-theme' ),
		__( 'Courier Check', 'custom-theme' ),
		'manage_woocommerce',
		'ct-courier-check',
		'custom_theme_courier_page'
	);
}
add_action( 'admin_menu', 'custom_theme_courier_menu', 99 );

/**
 * Tool page — form + result area driven by the shared admin JS.
 */
function custom_theme_courier_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Courier Risk Check', 'custom-theme' ); ?></h1>
		<p><?php esc_html_e( 'Enter a customer mobile number to see their delivery success ratio reported by the courier.', 'custom-theme' ); ?></p>
		<?php if ( ! custom_theme_courier_providers() ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'No courier API keys set — add your Steadfast API key and secret under Customize > Courier Check.', 'custom-theme' ); ?></p></div>
		<?php endif; ?>
		<form id="ctCourierTool" style="max-width:420px;">
			<input type="tel" id="ctCourierPhone" class="regular-text" placeholder="01XXXXXXXXX" pattern="01[0-9]{9}" required>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Check', 'custom-theme' ); ?></button>
			<label style="margin-left:8px;"><input type="checkbox" id="ctCourierFresh"> <?php esc_html_e( 'skip cache', 'custom-theme' ); ?></label>
			<label style="margin-left:8px;"><input type="checkbox" id="ctCourierDiag"> <?php esc_html_e( 'show raw API response', 'custom-theme' ); ?></label>
		</form>
		<div id="ctCourierResult" style="margin-top:16px;font-size:14px;"></div>
	</div>
	<?php
}

/**
 * Shared admin JS + badge CSS — printed only on the screens that need it
 * (orders lists, order edit, our tool page). One nonce covers all calls.
 */
function custom_theme_courier_admin_js() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'shop_order', 'woocommerce_page_wc-orders', 'woocommerce_page_ct-courier-check', 'woocommerce_page_ct-abandoned' ), true ) ) {
		return;
	}
	if ( ! custom_theme_courier_providers() ) {
		return;
	}
	$nonce = wp_create_nonce( 'ct_courier_check' );
	?>
	<style>
	.ct-cour{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600}
	.ct-cour-good{background:#e6f4ea;color:#137333}.ct-cour-mid{background:#fef7e0;color:#b06000}
	.ct-cour-bad{background:#fce8e6;color:#c5221f}.ct-cour-none{background:#f1f3f4;color:#5f6368}
	.ct-cour-err{background:#f1f3f4;color:#c5221f}
	#ctCourierResult .ct-cour{font-size:15px;padding:6px 14px}
	</style>
	<script>
	jQuery(function ($) {
		var NONCE = <?php echo wp_json_encode( $nonce ); ?>;
		function render(r) {
			if (!r || !r.ok) {
				var msg = (r && r.error) ? r.error : 'No data';
				return $('<span class="ct-cour ct-cour-err"></span>').text(msg);
			}
			if (0 === parseInt(r.total, 10) && r.ratio === null) {
				return $('<span class="ct-cour ct-cour-none"></span>').text('No record');
			}
			var ratio = r.ratio === null ? 0 : parseInt(r.ratio, 10);
			var cls = ratio >= 70 ? 'ct-cour-good' : (ratio >= 40 ? 'ct-cour-mid' : 'ct-cour-bad');
			var label = ratio + '%';
			if (parseInt(r.delivered, 10) >= 0) { label += ' (' + r.delivered + '/' + r.total + ')'; }
			return $('<span class="ct-cour ' + cls + '"></span>').text(label).attr('title', 'via ' + r.provider);
		}
		function check(phone, fresh, diag, done) {
			$.post(ajaxurl, { action: 'ct_courier_check', nonce: NONCE, phone: phone, fresh: (fresh || diag) ? 1 : 0, diag: diag ? 1 : 0 }, function (res) {
				done(res && res.data ? res.data : null);
			}).fail(function () { done(null); });
		}
		function renderDiag(r) {
			if (!r || !r.diag || !r.diag.length) { return null; }
			var $d = $('<details style="margin-top:10px;"><summary><?php echo esc_js( __( 'API response', 'custom-theme' ) ); ?></summary></details>');
			r.diag.forEach(function (e) {
				$d.append($('<div style="margin:6px 0;"></div>')
					.append($('<strong></strong>').text(e.endpoint + ' → HTTP ' + e.code + (e.parsed ? ' (parsed)' : ' (not parsed)')))
					.append($('<pre style="white-space:pre-wrap;background:#f6f7f7;border:1px solid #ddd;padding:8px;max-height:200px;overflow:auto;font-size:12px;"></pre>').text(e.body || '')));
			});
			return $d;
		}
		$(document).on('click', '.ct-cour-btn', function (e) {
			e.preventDefault();
			var $b = $(this);
			$b.prop('disabled', true).text('…');
			check($b.data('phone'), false, false, function (r) { $b.replaceWith(render(r)); });
		});
		var $auto = $('#ctCourierAuto');
		if ($auto.length) {
			check($auto.data('phone'), false, false, function (r) {
				$auto.empty().append(render(r));
				$auto.append(' <a href="#" id="ctCourierRecheck"><?php echo esc_js( __( 'recheck', 'custom-theme' ) ); ?></a>');
			});
		}
		$(document).on('click', '#ctCourierRecheck', function (e) {
			e.preventDefault();
			var $a = $(this);
			$a.text('…');
			check($auto.data('phone'), true, false, function (r) { $auto.empty().append(render(r)); });
		});
		$('#ctCourierTool').on('submit', function (e) {
			e.preventDefault();
			var $res = $('#ctCourierResult').text('Checking…');
			check($('#ctCourierPhone').val(), $('#ctCourierFresh').is(':checked'), $('#ctCourierDiag').is(':checked'), function (r) {
				$res.empty().append(render(r));
				var $diag = renderDiag(r);
				if ($diag) { $res.append($diag); }
			});
		});
	});
	</script>
	<?php
}
add_action( 'admin_footer', 'custom_theme_courier_admin_js' );
