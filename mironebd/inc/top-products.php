<?php
/**
 * Top Products — merchant-curated product gallery on every single product
 * page. The merchant picks "top stock" products once; the grid shows under
 * each product like a Related section, keeping ad traffic browsing chosen
 * inventory.
 *
 * Single source of truth = the mironebd_tp_products theme_mod (ordered,
 * comma-separated product IDs). Three UIs edit it:
 *  - WooCommerce → Top Products admin page (search/add/reorder/remove +
 *    live stock badges)
 *  - a per-product checkbox in Product data → Inventory
 *  - a Customizer textarea (same data, order-statuses dual-UI precedent)
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse the stored pick list — accepts commas and/or newlines so the
 * Customizer textarea can use one ID per line while admin saves commas.
 *
 * @return int[] Ordered, deduplicated product IDs.
 */
function custom_theme_tp_ids() {
	$raw = (string) get_theme_mod( 'mironebd_tp_products', '' );
	$ids = array();
	foreach ( preg_split( '/[\s,]+/', $raw ) as $part ) {
		$id = absint( $part );
		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * Persist the pick list (normalised to commas) and invalidate caches.
 * Fires LiteSpeed's purge-all when the plugin is present — the picks are
 * server-rendered into cached product pages, so a stale list would
 * otherwise linger until the next natural purge.
 *
 * @param int[] $ids Product IDs in display order.
 * @return int[] The normalised list that was stored.
 */
function custom_theme_tp_store_ids( $ids ) {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	set_theme_mod( 'mironebd_tp_products', implode( ',', $ids ) );
	delete_transient( 'ct_tp_ids' );
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	return $ids;
}

/**
 * Picks eligible for display: existing products only, optionally skipping
 * out-of-stock items (they stay in the list and reappear on restock).
 * Resolved list is cached for five minutes — stock flips mid-session are
 * tolerated the same way Related product staleness is under page caching.
 *
 * @param int $current_id Product being viewed — excluded from the result.
 * @return int[]
 */
function custom_theme_tp_visible_ids( $current_id = 0 ) {
	$ids = custom_theme_tp_ids();
	if ( ! $ids || ! function_exists( 'wc_get_product' ) ) {
		return array();
	}

	$hide_oos = (bool) get_theme_mod( 'mironebd_tp_hide_oos', true );
	$sig      = md5( implode( ',', $ids ) . '|' . ( $hide_oos ? 'h' : 'a' ) );
	$cached   = get_transient( 'ct_tp_ids' );
	if ( is_array( $cached ) && isset( $cached['sig'], $cached['ids'] ) && $cached['sig'] === $sig ) {
		$ids = array_map( 'absint', (array) $cached['ids'] );
	} else {
		$keep = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && ( ! $hide_oos || $product->is_in_stock() ) ) {
				$keep[] = $id;
			}
		}
		$ids = $keep;
		set_transient( 'ct_tp_ids', array( 'sig' => $sig, 'ids' => $ids ), 5 * MINUTE_IN_SECONDS );
	}

	if ( $current_id ) {
		$ids = array_values( array_diff( $ids, array( (int) $current_id ) ) );
	}
	return $ids;
}

/*
|----------------------------------------------------------------------
| Front-end — curated grid on the single product page
|----------------------------------------------------------------------
*/

/**
 * Render the Top Products section. Priority comes from the Customizer
 * position setting; registered once at file load (theme_mod is an option
 * read, available this early).
 */
function custom_theme_tp_render() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! get_theme_mod( 'mironebd_tp_enable', true ) ) {
		return;
	}
	// No upper cap — the real bound is the pick list length. High counts
	// stay cheap: one include query, lazy images, LiteSpeed-cached page.
	$limit = max( 1, (int) get_theme_mod( 'mironebd_tp_limit', 8 ) );
	$ids   = array_slice( custom_theme_tp_visible_ids( get_the_ID() ), 0, $limit );
	if ( ! $ids ) {
		return;
	}
	$columns = (int) get_theme_mod( 'mironebd_tp_columns', 4 );
	if ( ! in_array( $columns, array( 2, 3, 4 ), true ) ) {
		$columns = 4;
	}
	// orderby 'include' keeps the merchant's pick order — the [products]
	// shortcode can't do this (it forces catalog ordering on post__in).
	$products = wc_get_products(
		array(
			'include' => $ids,
			'orderby' => 'include',
			'status'  => 'publish',
			'limit'   => $limit,
		)
	);
	if ( ! $products ) {
		return;
	}
	$title = trim( (string) get_theme_mod( 'mironebd_tp_title', __( 'Top Products', 'custom-theme' ) ) );
	?>
	<section class="ct-products-row ct-top-picks ct-tp-cols-<?php echo esc_attr( $columns ); ?>">
		<?php if ( '' !== $title ) : ?>
		<div class="section-head"><h2 class="section-title"><?php echo esc_html( $title ); ?></h2></div>
		<?php endif; ?>
		<?php woocommerce_product_loop_start(); ?>
			<?php
			foreach ( $products as $product ) {
				$post_object = get_post( $product->get_id() );
				setup_postdata( $GLOBALS['post'] = $post_object ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				wc_get_template_part( 'content', 'product' );
			}
			wp_reset_postdata();
			?>
		<?php woocommerce_product_loop_end(); ?>
	</section>
	<?php
}
$ct_tp_positions = array(
	'below_summary'  => 6,
	'above_related'  => 15,
	'below_related'  => 25,
);
$ct_tp_position  = get_theme_mod( 'mironebd_tp_position', 'above_related' );
add_action( 'woocommerce_after_single_product_summary', 'custom_theme_tp_render', isset( $ct_tp_positions[ $ct_tp_position ] ) ? $ct_tp_positions[ $ct_tp_position ] : 15 );

/*
|----------------------------------------------------------------------
| Admin — WooCommerce → Top Products manager page
|----------------------------------------------------------------------
*/

/**
 * Register the submenu.
 */
function custom_theme_tp_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Top Products', 'custom-theme' ),
		__( 'Top Products', 'custom-theme' ),
		'manage_woocommerce',
		'ct-top-products',
		'custom_theme_tp_page'
	);
}
add_action( 'admin_menu', 'custom_theme_tp_menu', 99 );

/**
 * Handle the save — rebuilds the ordered list from position inputs,
 * removal checkboxes and newly added products.
 */
function custom_theme_tp_save() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'ct_top_products' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'custom-theme' ) );
	}

	$keep = array();
	foreach ( custom_theme_tp_ids() as $id ) {
		$order = isset( $_POST['ct_tp_order'][ $id ] ) ? (int) $_POST['ct_tp_order'][ $id ] : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$keep[ $id ] = $order;
	}
	$remove = isset( $_POST['ct_tp_remove'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ct_tp_remove'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( $remove as $id ) {
		unset( $keep[ $id ] );
	}
	asort( $keep, SORT_NUMERIC );
	$ids = array_keys( $keep );

	$add = isset( $_POST['ct_tp_add'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ct_tp_add'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( $add as $id ) {
		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}

	$limit = isset( $_POST['ct_tp_limit'] ) ? absint( wp_unslash( $_POST['ct_tp_limit'] ) ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( $limit ) {
		set_theme_mod( 'mironebd_tp_limit', $limit );
	}

	custom_theme_tp_store_ids( $ids );
	wp_safe_redirect( admin_url( 'admin.php?page=ct-top-products&ct_msg=saved' ) );
	exit;
}
add_action( 'admin_post_ct_save_top_products', 'custom_theme_tp_save' );

/**
 * Stock badge for the manager table.
 *
 * @param WC_Product $product Product object.
 */
function custom_theme_tp_stock_badge( $product ) {
	if ( $product->is_in_stock() ) {
		$qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : -1;
		/* translators: %d: units in stock */
		$label = $qty > 0 ? sprintf( __( 'In stock (%d)', 'custom-theme' ), $qty ) : __( 'In stock', 'custom-theme' );
		printf( '<span class="ct-tp-stock ct-tp-in">%s</span>', esc_html( $label ) );
	} else {
		printf( '<span class="ct-tp-stock ct-tp-out">%s</span>', esc_html__( 'Out of stock', 'custom-theme' ) );
	}
}

/**
 * Render the manager page: picks table + product search/add.
 */
function custom_theme_tp_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$ids    = custom_theme_tp_ids();
	$msg    = isset( $_GET['ct_msg'] ) ? sanitize_key( $_GET['ct_msg'] ) : '';
	$search = isset( $_GET['ct_tp_search'] ) ? sanitize_text_field( wp_unslash( $_GET['ct_tp_search'] ) ) : '';
	$cat    = isset( $_GET['ct_tp_cat'] ) ? sanitize_title( wp_unslash( $_GET['ct_tp_cat'] ) ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Top Products', 'custom-theme' ); ?></h1>
		<p><?php esc_html_e( 'Picked products appear in the "Top Products" grid on every product page. Manage position and titles under Customize → Top Products Gallery.', 'custom-theme' ); ?></p>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Top products saved.', 'custom-theme' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ct_save_top_products" />
			<?php wp_nonce_field( 'ct_top_products' ); ?>

			<table class="widefat striped" style="max-width:860px;">
				<thead>
					<tr>
						<th style="width:56px;"><?php esc_html_e( 'Image', 'custom-theme' ); ?></th>
						<th><?php esc_html_e( 'Product', 'custom-theme' ); ?></th>
						<th style="width:110px;"><?php esc_html_e( 'Price', 'custom-theme' ); ?></th>
						<th style="width:140px;"><?php esc_html_e( 'Stock', 'custom-theme' ); ?></th>
						<th style="width:70px;"><?php esc_html_e( 'Order', 'custom-theme' ); ?></th>
						<th style="width:80px;"><?php esc_html_e( 'Remove', 'custom-theme' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$pos = 1;
					foreach ( $ids as $id ) :
						$product = wc_get_product( $id );
						if ( ! $product ) :
							?>
						<tr>
							<td colspan="3"><code>#<?php echo esc_html( $id ); ?></code> <?php esc_html_e( '(deleted product)', 'custom-theme' ); ?></td>
							<td>—</td>
							<td><input type="number" name="ct_tp_order[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $pos ); ?>" min="0" style="width:56px;" /></td>
							<td><input type="checkbox" name="ct_tp_remove[]" value="<?php echo esc_attr( $id ); ?>" /></td>
						</tr>
							<?php
							$pos++;
							continue;
						endif;
						?>
						<tr>
							<td><?php echo wp_kses_post( $product->get_image( array( 48, 48 ) ) ); ?></td>
							<td><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></td>
							<td><?php echo wp_kses_post( $product->get_price_html() ); ?></td>
							<td><?php custom_theme_tp_stock_badge( $product ); ?></td>
							<td><input type="number" name="ct_tp_order[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $pos ); ?>" min="0" style="width:56px;" /></td>
							<td><input type="checkbox" name="ct_tp_remove[]" value="<?php echo esc_attr( $id ); ?>" /></td>
						</tr>
						<?php
						$pos++;
					endforeach;
					?>
					<?php if ( empty( $ids ) ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'No products picked yet — search below to add some.', 'custom-theme' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>

			<p style="max-width:860px;">
				<label for="ct_tp_limit"><strong><?php esc_html_e( 'Maximum products shown on product pages', 'custom-theme' ); ?></strong></label><br>
				<input type="number" id="ct_tp_limit" name="ct_tp_limit" value="<?php echo esc_attr( get_theme_mod( 'mironebd_tp_limit', 8 ) ); ?>" min="1" style="width:80px;" />
				<span class="description"><?php esc_html_e( 'Same setting as Customize → Top Products Gallery. No cap — your pick count is the limit.', 'custom-theme' ); ?></span>
			</p>

			<?php submit_button( __( 'Save changes', 'custom-theme' ) ); ?>
		</form>

		<div style="max-width:860px;margin:24px 0 12px;padding:16px 20px;background:#fff;border:1px solid #c3c4c7;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Add products', 'custom-theme' ); ?></h2>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="ct-top-products" />
				<p>
					<label for="ct_tp_cat"><?php esc_html_e( 'Browse by category', 'custom-theme' ); ?></label><br>
					<?php
					wp_dropdown_categories(
						array(
							'taxonomy'        => 'product_cat',
							'name'            => 'ct_tp_cat',
							'id'              => 'ct_tp_cat',
							'class'           => 'postform',
							'show_option_all' => __( 'All categories', 'custom-theme' ),
							'hierarchical'    => true,
							'value_field'     => 'slug',
							'selected'        => $cat,
						)
					);
					?>
				</p>
				<p>
					<label for="ct_tp_search"><?php esc_html_e( '…and/or search by name', 'custom-theme' ); ?></label><br>
					<input type="search" id="ct_tp_search" name="ct_tp_search" value="<?php echo esc_attr( $search ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. backpack, saree…', 'custom-theme' ); ?>" />
					<?php submit_button( __( 'Find products', 'custom-theme' ), 'secondary', 'submit', false ); ?>
				</p>
			</form>
		</div>

		<?php
		// Results show once the find form has been submitted (either field),
		// or a plain category/name filter is present.
		if ( isset( $_GET['ct_tp_search'] ) || isset( $_GET['ct_tp_cat'] ) ) :
			$query_args = array(
				'status' => 'publish',
				'limit'  => 20,
			);
			if ( '' !== $search ) {
				$query_args['s'] = $search;
			}
			if ( '' !== $cat ) {
				$query_args['category'] = array( $cat );
			}
			$found = wc_get_products( $query_args );
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:860px;">
				<input type="hidden" name="action" value="ct_save_top_products" />
				<?php wp_nonce_field( 'ct_top_products' ); ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th style="width:56px;"><?php esc_html_e( 'Image', 'custom-theme' ); ?></th>
							<th><?php esc_html_e( 'Product', 'custom-theme' ); ?></th>
							<th style="width:110px;"><?php esc_html_e( 'Price', 'custom-theme' ); ?></th>
							<th style="width:140px;"><?php esc_html_e( 'Stock', 'custom-theme' ); ?></th>
							<th style="width:80px;"><?php esc_html_e( 'Add', 'custom-theme' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $found as $product ) : ?>
							<tr>
								<td><?php echo wp_kses_post( $product->get_image( array( 48, 48 ) ) ); ?></td>
								<td><a href="<?php echo esc_url( get_edit_post_link( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></td>
								<td><?php echo wp_kses_post( $product->get_price_html() ); ?></td>
								<td><?php custom_theme_tp_stock_badge( $product ); ?></td>
								<td>
									<?php if ( in_array( $product->get_id(), $ids, true ) ) : ?>
										<em><?php esc_html_e( 'Picked', 'custom-theme' ); ?></em>
									<?php else : ?>
										<input type="checkbox" name="ct_tp_add[]" value="<?php echo esc_attr( $product->get_id() ); ?>" />
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( empty( $found ) ) : ?>
							<tr><td colspan="5"><?php esc_html_e( 'No products matched that search.', 'custom-theme' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
				<?php submit_button( __( 'Add selected', 'custom-theme' ) ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Badge styling on the manager page only.
 */
function custom_theme_tp_admin_css() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'woocommerce_page_ct-top-products' !== $screen->id ) {
		return;
	}
	echo '<style>.ct-tp-stock{display:inline-block;padding:3px 10px;border-radius:10px;font-size:11px;font-weight:600}.ct-tp-in{background:#e6f4ea;color:#137333}.ct-tp-out{background:#fce8e8;color:#b32d2e}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'admin_head', 'custom_theme_tp_admin_css' );

/*
|----------------------------------------------------------------------
| Per-product checkbox + products-list column
|----------------------------------------------------------------------
*/

/**
 * Inventory-tab checkbox — same slot as the price-hook field so it renders
 * for every product type. Checkbox state is derived from the global list.
 */
function custom_theme_tp_field() {
	woocommerce_wp_checkbox(
		array(
			'id'          => 'ct_top_pick',
			'label'       => __( 'Top Products gallery', 'custom-theme' ),
			'description' => __( 'Show this product in the curated "Top Products" grid on all product pages. Reorder under WooCommerce → Top Products.', 'custom-theme' ),
			'value'       => in_array( get_the_ID(), custom_theme_tp_ids(), true ) ? 'yes' : 'no',
		)
	);
}
add_action( 'woocommerce_product_options_sku', 'custom_theme_tp_field' );

/**
 * Sync the checkbox into the global pick list on product save — the
 * product form's own nonce is verified by WooCommerce before this hook.
 *
 * @param int $post_id Product id.
 */
function custom_theme_tp_product_save( $post_id ) {
	if ( ! current_user_can( 'edit_product', $post_id ) ) {
		return;
	}
	$ids    = custom_theme_tp_ids();
	$picked = isset( $_POST['ct_top_pick'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['ct_top_pick'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$in     = in_array( (int) $post_id, $ids, true );

	if ( $picked && ! $in ) {
		$ids[] = (int) $post_id;
		custom_theme_tp_store_ids( $ids );
	} elseif ( ! $picked && $in ) {
		custom_theme_tp_store_ids( array_values( array_diff( $ids, array( (int) $post_id ) ) ) );
	}
}
add_action( 'woocommerce_process_product_meta', 'custom_theme_tp_product_save' );

/**
 * "Top pick" column on the products list — coverage at a glance.
 *
 * @param array $columns Admin columns.
 * @return array
 */
function custom_theme_tp_column( $columns ) {
	$columns['ct_top_pick'] = __( 'Top pick', 'custom-theme' );
	return $columns;
}
add_filter( 'manage_edit-product_columns', 'custom_theme_tp_column' );

/**
 * Column value.
 *
 * @param string $column  Column key.
 * @param int    $post_id Product id.
 */
function custom_theme_tp_column_val( $column, $post_id ) {
	if ( 'ct_top_pick' !== $column ) {
		return;
	}
	echo in_array( (int) $post_id, custom_theme_tp_ids(), true )
		? '<span style="color:#137333;font-weight:700;" title="' . esc_attr__( 'Shown in the Top Products grid', 'custom-theme' ) . '">&#10003;</span>'
		: '<span style="color:#c3c4c7;">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'manage_product_posts_custom_column', 'custom_theme_tp_column_val', 10, 2 );
