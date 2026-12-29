<?php
/**
 * Lightweight custom order statuses — replaces the Custom Order Status
 * plugin. Statuses come from a Customizer textarea (slug | Label | #hex),
 * auto-seeded from the previous plugin's leftover posts and from wc-*
 * statuses already used by orders, so no order ever loses its label.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse the configured status list — slug => [ label, color ].
 * Falls back to the auto-seed when the textarea is empty.
 *
 * @return array
 */
function ct_order_status_list() {
	$raw = get_theme_mod( 'cf_order_statuses', '' );
	if ( '' === trim( (string) $raw ) ) {
		$raw = ct_order_statuses_seed();
	}
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
			continue;
		}
		$slug = preg_replace( '/^wc-/', '', sanitize_title( $parts[0] ) );
		// post_status is varchar(20); "wc-" leaves 17 usable characters.
		if ( '' === $slug || strlen( $slug ) > 17 ) {
			continue;
		}
		$color        = isset( $parts[2] ) ? sanitize_hex_color( $parts[2] ) : '';
		$out[ $slug ] = array(
			'label' => sanitize_text_field( $parts[1] ),
			'color' => $color ? $color : '',
		);
	}
	return $out;
}

/**
 * Build the seed list once: leftover custom_order_status posts give
 * slug+label; a scan of wc-* statuses actually present on orders catches
 * anything the posts missed — that pair guarantees label parity.
 *
 * @return string
 */
function ct_order_statuses_seed() {
	$cached = get_transient( 'ct_order_status_seed' );
	if ( false !== $cached ) {
		return $cached;
	}

	$seed = array();
	foreach (
		get_posts(
			array(
				'post_type'      => 'custom_order_status',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		) as $p
	) {
		if ( '' !== $p->post_name ) {
			$seed[ $p->post_name ] = $p->post_title;
		}
	}

	global $wpdb;
	$core    = array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed', 'wc-checkout-draft' );
	$queries = array();
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'wc_orders' ) ) ) {
		$queries[] = "SELECT DISTINCT status FROM {$wpdb->prefix}wc_orders WHERE status LIKE 'wc-%'";
	}
	$queries[] = $wpdb->prepare( "SELECT DISTINCT post_status FROM {$wpdb->posts} WHERE post_type IN ('shop_order','shop_order_placehold') AND post_status LIKE %s", 'wc-%' );
	foreach ( $queries as $sql ) {
		foreach ( (array) $wpdb->get_col( $sql ) as $st ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( in_array( $st, $core, true ) || ! preg_match( '/^wc-[a-z0-9_\-]+$/', $st ) ) {
				continue;
			}
			$slug = substr( $st, 3 );
			if ( ! isset( $seed[ $slug ] ) ) {
				$seed[ $slug ] = ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );
			}
		}
	}

	$palette = array( '#8e44ad', '#e67e22', '#f1c40f', '#3498db', '#16a085', '#95a5a6', '#e74c3c', '#2ecc71', '#7f8c8d', '#c0392b' );
	$lines   = array();
	$i       = 0;
	foreach ( $seed as $slug => $label ) {
		$lines[] = $slug . ' | ' . $label . ' | ' . $palette[ $i % count( $palette ) ];
		$i++;
	}
	$raw = implode( "\n", $lines );
	set_transient( 'ct_order_status_seed', $raw, WEEK_IN_SECONDS );
	return $raw;
}

/**
 * Register each status with WP, then surface it via wc_order_statuses so
 * order edit dropdowns, list filters and bulk actions pick it up (HPOS-safe).
 */
function ct_register_order_statuses() {
	foreach ( ct_order_status_list() as $slug => $s ) {
		register_post_status(
			'wc-' . $slug,
			array(
				'label'                     => $s['label'],
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: order count */
				'label_count'               => _n_noop( $s['label'] . ' <span class="count">(%s)</span>', $s['label'] . ' <span class="count">(%s)</span>', 'custom-theme' ),
			)
		);
	}
}
add_action( 'init', 'ct_register_order_statuses' );

/**
 * @param array $statuses Registered WC order statuses.
 * @return array
 */
function ct_wc_order_statuses( $statuses ) {
	foreach ( ct_order_status_list() as $slug => $s ) {
		$statuses[ 'wc-' . $slug ] = $s['label'];
	}
	return $statuses;
}
add_filter( 'wc_order_statuses', 'ct_wc_order_statuses' );

/**
 * Surface custom statuses in the orders list bulk-actions dropdown.
 * WC hardcodes only processing/on-hold/completed/cancelled in both list
 * tables, but its mark_* handler already accepts any registered status —
 * so we only extend the dropdown (legacy CPT + HPOS screens) and core
 * still does the validation and status update.
 *
 * @param array $actions Existing bulk actions.
 * @return array
 */
function ct_order_bulk_actions( $actions ) {
	foreach ( ct_order_status_list() as $slug => $s ) {
		/* translators: %s: custom status label */
		$actions[ 'mark_' . $slug ] = sprintf( __( 'Change status to %s', 'custom-theme' ), $s['label'] );
	}
	return $actions;
}
add_filter( 'bulk_actions-edit-shop_order', 'ct_order_bulk_actions' );
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'ct_order_bulk_actions' );

/**
 * Colored status badges on the orders list + order edit + our settings page.
 */
function ct_order_statuses_admin_css() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'edit-shop_order', 'shop_order', 'woocommerce_page_ct-order-statuses' ), true ) ) {
		return;
	}
	$css = '';
	foreach ( ct_order_status_list() as $slug => $s ) {
		if ( '' !== $s['color'] ) {
			$css .= '.order-status.status-' . esc_attr( $slug ) . '{background:' . esc_attr( $s['color'] ) . ';color:#fff;}';
		}
	}
	if ( 'woocommerce_page_ct-order-statuses' === $screen->id ) {
		$css .= '.order-status{display:inline-block;padding:3px 10px;border-radius:3px;font-size:12px;font-weight:600;background:#999;color:#fff;}'
			. '.ct-status-table td{vertical-align:middle;}'
			. '.ct-status-table input[type=text]{width:100%;max-width:260px;}'
			. '.ct-status-table input[type=color]{width:42px;height:30px;padding:2px;border:1px solid #c3c4c7;cursor:pointer;}'
			. '.ct-add-card{max-width:720px;margin-top:24px;padding:16px 20px;background:#fff;border:1px solid #c3c4c7;}'
			. '.ct-add-card label{font-weight:600;display:block;margin:12px 0 4px;}';
	}
	if ( $css ) {
		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'admin_head', 'ct_order_statuses_admin_css' );

/**
 * WooCommerce → Order Statuses — merchant-friendly manager page.
 * The textarea theme_mod stays the single source of truth; this page just
 * edits the same data in table form, so both UIs stay in sync.
 */
function ct_order_statuses_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Order Statuses', 'custom-theme' ),
		__( 'Order Statuses', 'custom-theme' ),
		'manage_woocommerce',
		'ct-order-statuses',
		'ct_order_statuses_page'
	);
}
add_action( 'admin_menu', 'ct_order_statuses_menu', 99 );

/**
 * Handle save + add before the page renders (admin-post.php target).
 */
function ct_order_statuses_save() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'ct_order_statuses' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}

	$lines  = array();
	$status = isset( $_POST['ct_status'] ) ? (array) wp_unslash( $_POST['ct_status'] ) : array();
	foreach ( $status as $slug => $row ) {
		$slug = preg_replace( '/^wc-/', '', sanitize_title( $slug ) );
		if ( '' === $slug || strlen( $slug ) > 17 || ! empty( $row['delete'] ) ) {
			continue;
		}
		$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
		if ( '' === $label ) {
			continue;
		}
		$color   = isset( $row['color'] ) ? sanitize_hex_color( $row['color'] ) : '';
		$lines[] = $slug . ' | ' . $label . ' | ' . ( $color ? $color : '' );
	}

	$error = '';
	if ( ! empty( $_POST['ct_new_label'] ) ) {
		$label = sanitize_text_field( wp_unslash( $_POST['ct_new_label'] ) );
		$slug  = isset( $_POST['ct_new_slug'] ) && '' !== trim( (string) $_POST['ct_new_slug'] )
			? sanitize_title( wp_unslash( $_POST['ct_new_slug'] ) )
			: sanitize_title( $label );
		$slug  = preg_replace( '/^wc-/', '', $slug );
		$color = isset( $_POST['ct_new_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['ct_new_color'] ) ) : '';

		if ( '' === $slug || strlen( $slug ) > 17 ) {
			$error = 'invalid_slug';
		} elseif ( isset( ct_order_status_list()[ $slug ] ) || isset( wc_get_order_statuses()[ 'wc-' . $slug ] ) ) {
			$error = 'duplicate';
		} else {
			$lines[] = $slug . ' | ' . $label . ' | ' . ( $color ? $color : '#64748b' );
		}
	}

	if ( ! $error ) {
		set_theme_mod( 'cf_order_statuses', implode( "\n", $lines ) );
	}
	$redirect = admin_url( 'admin.php?page=ct-order-statuses&ct_msg=' . ( $error ? $error : 'saved' ) );
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_ct_save_order_statuses', 'ct_order_statuses_save' );

/**
 * Render the Order Statuses manager.
 */
function ct_order_statuses_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$list      = ct_order_status_list();
	$is_seeded = '' === trim( (string) get_theme_mod( 'cf_order_statuses', '' ) );
	$msg       = isset( $_GET['ct_msg'] ) ? sanitize_key( $_GET['ct_msg'] ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Custom Order Statuses', 'custom-theme' ); ?></h1>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Statuses saved.', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'invalid_slug' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'That status slug is invalid or too long (max 17 characters, lowercase letters/numbers/hyphens).', 'custom-theme' ); ?></p></div>
		<?php elseif ( 'duplicate' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'A status with that slug already exists.', 'custom-theme' ); ?></p></div>
		<?php endif; ?>

		<?php if ( $is_seeded ) : ?>
			<div class="notice notice-info"><p><?php esc_html_e( 'These statuses were auto-imported from your previous plugin and existing orders. Click "Save changes" once to lock this list in.', 'custom-theme' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ct_save_order_statuses" />
			<?php wp_nonce_field( 'ct_order_statuses' ); ?>

			<table class="widefat striped ct-status-table" style="max-width:720px;">
				<thead>
					<tr>
						<th style="width:180px;"><?php esc_html_e( 'Preview', 'custom-theme' ); ?></th>
						<th><?php esc_html_e( 'Status name', 'custom-theme' ); ?></th>
						<th style="width:90px;"><?php esc_html_e( 'Color', 'custom-theme' ); ?></th>
						<th style="width:170px;"><?php esc_html_e( 'Slug (fixed)', 'custom-theme' ); ?></th>
						<th style="width:80px;"><?php esc_html_e( 'Remove', 'custom-theme' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $list as $slug => $s ) : ?>
						<tr>
							<td><mark class="order-status status-<?php echo esc_attr( $slug ); ?>"><span><?php echo esc_html( $s['label'] ); ?></span></mark></td>
							<td><input type="text" name="ct_status[<?php echo esc_attr( $slug ); ?>][label]" value="<?php echo esc_attr( $s['label'] ); ?>" /></td>
							<td><input type="color" name="ct_status[<?php echo esc_attr( $slug ); ?>][color]" value="<?php echo esc_attr( $s['color'] ? $s['color'] : '#999999' ); ?>" /></td>
							<td><code>wc-<?php echo esc_html( $slug ); ?></code></td>
							<td><input type="checkbox" name="ct_status[<?php echo esc_attr( $slug ); ?>][delete]" value="1" /></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( empty( $list ) ) : ?>
						<tr><td colspan="5"><?php esc_html_e( 'No custom statuses yet — add one below.', 'custom-theme' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>

			<div class="ct-add-card">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Add new status', 'custom-theme' ); ?></h2>
				<label for="ct_new_label"><?php esc_html_e( 'Status name (e.g. Phone call done)', 'custom-theme' ); ?></label>
				<input type="text" id="ct_new_label" name="ct_new_label" class="regular-text" />
				<label for="ct_new_slug"><?php esc_html_e( 'Slug — optional, auto-created from the name', 'custom-theme' ); ?></label>
				<input type="text" id="ct_new_slug" name="ct_new_slug" class="regular-text" placeholder="phone-call-done" />
				<label for="ct_new_color"><?php esc_html_e( 'Badge color', 'custom-theme' ); ?></label>
				<input type="color" id="ct_new_color" name="ct_new_color" value="#64748b" />
			</div>

			<?php submit_button( __( 'Save changes', 'custom-theme' ) ); ?>
		</form>
		<p class="description"><?php esc_html_e( 'Removing a status does not delete any orders — those orders keep their data and the slug can be re-added anytime.', 'custom-theme' ); ?></p>
		<?php if ( function_exists( 'custom_theme_guard_blocked_count' ) && custom_theme_guard_blocked_count() ) : ?>
		<p class="description">
			<?php
			printf(
				/* translators: %d: number of blocked order attempts */
				esc_html__( 'Fake Order Guard has blocked %d suspicious order attempt(s). Tune it under Customize > Fake Order Guard.', 'custom-theme' ),
				(int) custom_theme_guard_blocked_count()
			);
			?>
		</p>
		<?php endif; ?>
	</div>
	<?php
}
