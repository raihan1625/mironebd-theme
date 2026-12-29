<?php
/**
 * Real Reviews — verified customer review submission.
 *
 * A "Write a review" button on the product page opens a modal. The
 * customer proves they actually bought: the mobile number they ordered
 * with is live-checked against real orders (wc_get_orders maps
 * billing_phone on both HPOS and legacy storage). Only then does the
 * review form unlock — and the submit endpoint re-verifies server-side,
 * so the JS step is never trusted.
 *
 * Accepted submissions become REAL pending WooCommerce review comments
 * (comment_type='review', comment_approved=0) — manual admin approval is
 * mandatory by construction, and approved reviews feed WC's review
 * count, the Reviews tab AND the theme's .ct-ar display layer (real
 * rows render first).
 *
 * No WP nonces on the public endpoints (LiteSpeed-cached pages ship
 * stale nonces) — honeypot + JS-presence token + transient rate limits
 * + server-side re-verification instead. Deliberate, per theme contract.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the write-a-review feature is on. Requires the auto-reviews
 * display layer itself to be enabled.
 *
 * @return bool
 */
function custom_theme_rr_enabled() {
	return custom_theme_ar_enabled() && get_theme_mod( 'mironebd_ar_wr_enabled', true );
}

/**
 * Generic transient rate limit — same mechanics as order-guard/wheel:
 * count inside the window, true when over.
 *
 * @param string $key    Transient key (already namespaced per caller).
 * @param int    $max    Max hits inside the window.
 * @param int    $window Window in seconds.
 * @return bool
 */
function custom_theme_rr_hit_limit( $key, $max, $window ) {
	if ( ! $max || ! $window ) {
		return false;
	}
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * Find the newest live order billed to a phone — the "has this number
 * actually bought" check. billing_phone works on both HPOS and legacy
 * (same call order-guard uses).
 *
 * @param string $phone Normalized BD mobile (01XXXXXXXXX).
 * @return WC_Order|false
 */
function custom_theme_rr_match_order( $phone ) {
	if ( '' === $phone || ! function_exists( 'wc_get_orders' ) ) {
		return false;
	}
	$orders = wc_get_orders(
		array(
			'billing_phone' => $phone,
			'limit'         => 5,
			'orderby'       => 'date',
			'order'         => 'DESC',
		)
	);
	// Dead/abandoned attempts never vouch for a buyer — same doctrine as
	// the order-guard skip list, plus pending (unpaid) and refunded.
	$skip = array( 'cancelled', 'failed', 'trash', 'checkout-draft', 'auto-draft', 'pending', 'refunded' );
	foreach ( $orders as $order ) {
		if ( ! in_array( $order->get_status(), $skip, true ) ) {
			return $order;
		}
	}
	return false;
}

/**
 * Approved real review comments → display rows for the .ct-ar grid.
 *
 * @param int $product_id Product id.
 * @return array[] Rows with keys name/rating/when/text/city/real.
 */
function custom_theme_rr_real_rows( $product_id ) {
	if ( ! custom_theme_rr_enabled() ) {
		return array();
	}
	$comments = get_comments(
		array(
			'post_id' => $product_id,
			'type'    => 'review',
			'status'  => 'approve',
			'number'  => 12,
			'orderby' => 'comment_date',
			'order'   => 'DESC',
		)
	);
	$out = array();
	foreach ( $comments as $c ) {
		$out[] = array(
			'name'   => $c->comment_author,
			'rating' => min( 5, max( 1, absint( get_comment_meta( $c->comment_ID, 'rating', true ) ) ) ),
			'when'   => date_i18n( get_option( 'date_format' ), strtotime( $c->comment_date ) ),
			'text'   => $c->comment_content,
			'real'   => true,
		);
	}
	return $out;
}

/**
 * Shared guard chain for both endpoints — enabled, honeypot, JS token.
 * Sends the JSON error itself; returns true when the request must stop.
 *
 * @param string $action 'verify'|'submit' (picks the rate bucket).
 * @return bool
 */
function custom_theme_rr_blocked( $action ) {
	if ( ! custom_theme_rr_enabled() ) {
		wp_send_json_error( array( 'msg' => __( 'Reviews are closed right now.', 'custom-theme' ) ) );
		return true;
	}
	// Honeypot — a real browser never fills the off-screen field.
	if ( ! empty( $_POST['rr_website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		wp_send_json_error( array( 'msg' => __( 'Please reload this page and try again.', 'custom-theme' ) ) );
		return true;
	}
	if ( function_exists( 'custom_theme_guard_js_token_ok' ) && ! custom_theme_guard_js_token_ok() ) {
		wp_send_json_error( array( 'msg' => __( 'Please reload this page and try again.', 'custom-theme' ) ) );
		return true;
	}
	$ip = function_exists( 'custom_theme_client_ip' ) ? custom_theme_client_ip() : '';
	if ( '' !== $ip ) {
		$max    = 'verify' === $action ? 10 : 5;
		$window = 'verify' === $action ? HOUR_IN_SECONDS : DAY_IN_SECONDS;
		if ( custom_theme_rr_hit_limit( 'ct_rr_' . substr( $action, 0, 1 ) . '_' . md5( $ip ), $max, $window ) ) {
			wp_send_json_error( array( 'msg' => __( 'Too many attempts — please try again later.', 'custom-theme' ) ) );
			return true;
		}
	}
	return false;
}

/**
 * Verify endpoint — does this phone have a live order? The response
 * stays vague on failure so a number-prober learns nothing; on success
 * it hands back the billing name purely as a form prefill.
 */
function custom_theme_rr_verify_phone() {
	if ( custom_theme_rr_blocked( 'verify' ) ) {
		return;
	}
	$phone = isset( $_POST['phone'] ) ? custom_theme_courier_normalize_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '' === $phone ) {
		wp_send_json_error( array( 'msg' => __( 'Please enter a valid 11-digit mobile number.', 'custom-theme' ) ) );
	}
	$order = custom_theme_rr_match_order( $phone );
	if ( ! $order ) {
		wp_send_json_error( array( 'msg' => get_theme_mod( 'mironebd_ar_wr_nomatch', __( 'No order found with this number — only verified customers can review.', 'custom-theme' ) ) ) );
	}
	wp_send_json_success(
		array(
			'name' => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
		)
	);
}
add_action( 'wp_ajax_ct_ar_verify_phone', 'custom_theme_rr_verify_phone' );
add_action( 'wp_ajax_nopriv_ct_ar_verify_phone', 'custom_theme_rr_verify_phone' );

/**
 * Submit endpoint — creates a PENDING WC review comment. Re-verifies
 * phone→order itself; the verify step only shapes UX, never trust.
 */
function custom_theme_rr_submit_review() {
	if ( custom_theme_rr_blocked( 'submit' ) ) {
		return;
	}
	$pid    = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$phone  = isset( $_POST['phone'] ) ? custom_theme_courier_normalize_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$rating = isset( $_POST['rating'] ) ? absint( $_POST['rating'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$text   = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( ! $pid || 'product' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) {
		wp_send_json_error( array( 'msg' => __( 'Please reload this page and try again.', 'custom-theme' ) ) );
	}
	if ( '' === $phone || ! custom_theme_rr_match_order( $phone ) ) {
		wp_send_json_error( array( 'msg' => get_theme_mod( 'mironebd_ar_wr_nomatch', __( 'No order found with this number — only verified customers can review.', 'custom-theme' ) ) ) );
	}
	$name_len = function_exists( 'mb_strlen' ) ? mb_strlen( trim( $name ) ) : strlen( trim( $name ) );
	$text_len = function_exists( 'mb_strlen' ) ? mb_strlen( trim( $text ) ) : strlen( trim( $text ) );
	if ( $name_len < 2 || $text_len < 10 ) {
		wp_send_json_error( array( 'msg' => __( 'Please write your name and a review of at least 10 characters.', 'custom-theme' ) ) );
	}
	if ( $rating < 1 || $rating > 5 ) {
		wp_send_json_error( array( 'msg' => __( 'Please pick a star rating.', 'custom-theme' ) ) );
	}
	// Per-phone submission cap — slower than the IP cap, blocks a single
	// buyer (or a phone-guessing bot) from flooding the moderation queue.
	if ( custom_theme_rr_hit_limit( 'ct_rr_p_' . md5( $phone ), 3, DAY_IN_SECONDS ) ) {
		wp_send_json_error( array( 'msg' => __( 'Too many attempts — please try again later.', 'custom-theme' ) ) );
	}
	// One real review per buyer per product — dedupe key is a sha1 hash;
	// the plain number is stored separately for admin-side order matching
	// (never rendered on the frontend).
	$hash = sha1( $phone );
	$dup  = get_comments(
		array(
			'post_id'    => $pid,
			'type'       => 'review',
			'meta_key'   => '_ct_ar_ph',
			'meta_value' => $hash, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'number'     => 1,
			'status'     => 'all',
		)
	);
	if ( $dup ) {
		wp_send_json_error( array( 'msg' => __( 'You have already reviewed this product.', 'custom-theme' ) ) );
	}

	$cid = wp_insert_comment(
		array(
			'comment_post_ID'    => $pid,
			'comment_author'     => $name,
			'comment_content'    => $text,
			'comment_type'       => 'review',
			'comment_approved'   => 0, // Manual admin approval — mandatory.
			'comment_author_IP'  => function_exists( 'custom_theme_client_ip' ) ? custom_theme_client_ip() : '',
			'user_id'            => 0,
		)
	);
	if ( ! $cid ) {
		wp_send_json_error( array( 'msg' => __( 'Something went wrong — please try again.', 'custom-theme' ) ) );
	}
	add_comment_meta( $cid, 'rating', $rating, true );
	add_comment_meta( $cid, '_ct_ar_ph', $hash, true );
	add_comment_meta( $cid, '_ct_ar_phone', $phone, true );
	wp_send_json_success(
		array(
			'msg' => get_theme_mod( 'mironebd_ar_wr_success', __( 'Thank you! Your review is awaiting moderation.', 'custom-theme' ) ),
		)
	);
}
add_action( 'wp_ajax_ct_ar_submit_review', 'custom_theme_rr_submit_review' );
add_action( 'wp_ajax_nopriv_ct_ar_submit_review', 'custom_theme_rr_submit_review' );

/**
 * Modal markup — right drawer on desktop, bottom sheet on mobile (same
 * layout idiom as the video drawer). Printed inside .ct-ar so it only
 * exists when the section itself renders; per-user state stays client-
 * side (verify/submit run through uncached admin-ajax).
 *
 * @param int $pid Product id.
 */
function custom_theme_rr_modal( $pid ) {
	?>
	<div class="ct-rr-modal" id="ctRrModal">
		<div class="ct-rr-panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Write a review', 'custom-theme' ); ?>">
			<div class="ct-rr-head">
				<span class="ct-rr-title"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_title', __( 'Write a review', 'custom-theme' ) ) ); ?></span>
				<button type="button" class="ct-rr-close" aria-label="<?php esc_attr_e( 'Close', 'custom-theme' ); ?>">&times;</button>
			</div>
			<div class="ct-rr-body">
				<div class="ct-rr-step ct-rr-step-phone">
					<p class="ct-rr-hint"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_hint', __( 'Enter the mobile number you ordered with.', 'custom-theme' ) ) ); ?></p>
					<input type="tel" class="ct-rr-phone" placeholder="01XXXXXXXXX" inputmode="numeric" maxlength="14">
					<button type="button" class="ct-rr-verify"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_verify', __( 'Verify number', 'custom-theme' ) ) ); ?></button>
					<p class="ct-rr-msg" role="alert"></p>
				</div>
				<div class="ct-rr-step ct-rr-step-form" hidden>
					<input type="text" class="ct-rr-name" placeholder="<?php esc_attr_e( 'Your name *', 'custom-theme' ); ?>" maxlength="80">
					<div class="ct-rr-rate">
						<?php for ( $s = 1; $s <= 5; $s++ ) : ?>
						<button type="button" class="ct-rr-star" data-v="<?php echo (int) $s; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: star count */ __( '%d stars', 'custom-theme' ), $s ) ); ?>">&#9733;</button>
						<?php endfor; ?>
					</div>
					<textarea class="ct-rr-text" rows="4" maxlength="1000" placeholder="<?php echo esc_attr( get_theme_mod( 'mironebd_ar_wr_text_ph', __( 'Write your experience *', 'custom-theme' ) ) ); ?>"></textarea>
					<button type="button" class="ct-rr-submit"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_submit', __( 'Submit review', 'custom-theme' ) ) ); ?></button>
					<p class="ct-rr-msg" role="alert"></p>
				</div>
				<div class="ct-rr-step ct-rr-done" hidden>
					<p class="ct-rr-done-msg"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_success', __( 'Thank you! Your review is awaiting moderation.', 'custom-theme' ) ) ); ?></p>
				</div>
			</div>
			<input type="text" name="rr_website" class="ct-rr-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<input type="hidden" class="ct-rr-pid" value="<?php echo esc_attr( $pid ); ?>">
			<input type="hidden" name="ct_ts" class="ct-ts" value="">
		</div>
	</div>
	<?php
}

/*
|--------------------------------------------------------------------------
| Admin — buyer phone column on the Comments screen
|--------------------------------------------------------------------------
*/

/**
 * Add a "Phone" column to edit-comments.php so moderators can match a
 * pending review against the buyer's order before approving. Admin-only —
 * the meta is never rendered on the frontend.
 *
 * @param string[] $cols Existing columns.
 * @return string[] Columns with phone inserted before response.
 */
function custom_theme_rr_comments_col( $cols ) {
	$out = array();
	foreach ( $cols as $k => $label ) {
		if ( 'response' === $k ) {
			$out['ct_rr_phone'] = __( 'Phone', 'custom-theme' );
		}
		$out[ $k ] = $label;
	}
	if ( ! isset( $out['ct_rr_phone'] ) ) {
		$out['ct_rr_phone'] = __( 'Phone', 'custom-theme' );
	}
	return $out;
}
add_filter( 'manage_edit-comments_columns', 'custom_theme_rr_comments_col' );

/**
 * Print the stored buyer phone for review comments that carry one.
 *
 * @param string $col Column key.
 * @param int    $cid Comment ID.
 */
function custom_theme_rr_comments_cell( $col, $cid ) {
	if ( 'ct_rr_phone' !== $col ) {
		return;
	}
	$ph = get_comment_meta( $cid, '_ct_ar_phone', true );
	echo $ph ? esc_html( $ph ) : '—';
}
add_action( 'manage_comments_custom_column', 'custom_theme_rr_comments_cell', 10, 2 );

/**
 * Register a side meta box on the comment edit screen for phone-gated
 * reviews (they carry the _ct_ar_ph dedupe hash). Lets moderators see the
 * buyer's number while deciding on approval — admin-only, never rendered
 * on the frontend.
 */
function custom_theme_rr_comment_metabox_reg() {
	$cid = isset( $_GET['c'] ) ? absint( $_GET['c'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $cid || ! get_comment_meta( $cid, '_ct_ar_ph', true ) ) {
		return;
	}
	add_meta_box( 'ct-rr-phone', __( 'Verified review', 'custom-theme' ), 'custom_theme_rr_comment_metabox', 'comment', 'side' );
}
add_action( 'add_meta_boxes_comment', 'custom_theme_rr_comment_metabox_reg' );

/**
 * Print the captured buyer phone inside the comment-edit meta box.
 *
 * @param WP_Comment $comment Comment being edited.
 */
function custom_theme_rr_comment_metabox( $comment ) {
	$ph = get_comment_meta( $comment->comment_ID, '_ct_ar_phone', true );
	echo '<p>';
	if ( '' !== $ph ) {
		echo '<strong>' . esc_html__( 'Buyer phone:', 'custom-theme' ) . '</strong> ' . esc_html( $ph );
	} else {
		esc_html_e( 'Phone not captured — submitted before phone logging.', 'custom-theme' );
	}
	echo '</p>';
}

/**
 * Same "Phone" column on WooCommerce's own Product Reviews table
 * (Products → Reviews) — the screen where moderators actually approve
 * reviews; WP's Comments screen does not list review-type comments.
 *
 * @param string[] $cols Columns.
 * @return string[]
 */
function custom_theme_rr_wc_reviews_col( $cols ) {
	$out = array();
	foreach ( $cols as $k => $label ) {
		if ( 'response' === $k ) {
			$out['ct_rr_phone'] = __( 'Phone', 'custom-theme' );
		}
		$out[ $k ] = $label;
	}
	if ( ! isset( $out['ct_rr_phone'] ) ) {
		$out['ct_rr_phone'] = __( 'Phone', 'custom-theme' );
	}
	return $out;
}
add_filter( 'woocommerce_product_reviews_table_columns', 'custom_theme_rr_wc_reviews_col' );

/**
 * Render the phone cell on the WC Product Reviews table.
 *
 * @param WP_Comment $item Review comment row.
 */
function custom_theme_rr_wc_reviews_cell( $item ) {
	$ph = get_comment_meta( $item->comment_ID, '_ct_ar_phone', true );
	echo $ph ? esc_html( $ph ) : '—';
}
add_action( 'woocommerce_product_reviews_table_column_ct_rr_phone', 'custom_theme_rr_wc_reviews_cell' );
