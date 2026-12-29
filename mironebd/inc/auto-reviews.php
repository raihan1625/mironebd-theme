<?php
/**
 * Auto Reviews — per-product review section on single product pages.
 *
 * Primary source is the product's own review rows ("Auto Reviews" meta
 * box on the edit screen): a row-based editor where each review can be
 * edited, hidden or removed individually. A deterministic seeded
 * generator tops up short lists from global Customizer pools so a busy
 * catalog still shows coverage — the seed is the product id, so every
 * product displays a DIFFERENT set, and the same product always shows
 * the SAME set (LiteSpeed-safe: output is identical for every visitor).
 * Generated rows can be hidden per-row or copied into the editable list.
 *
 * Nothing is written to wp_comments and WC's review_count/schema stay
 * untouched — this is a display layer, not a fake comment factory.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the feature can render at all.
 *
 * @return bool
 */
function custom_theme_ar_enabled() {
	return class_exists( 'WooCommerce' ) && get_theme_mod( 'mironebd_ar_enabled', true );
}

/*
|----------------------------------------------------------------------
| Per-product data — storage helpers
|----------------------------------------------------------------------
*/

/**
 * Parse a reviews textarea into structured rows (legacy storage format).
 * Line format: Name | rating | when | text | city(optional)
 *  - rating: 1–5 integer (clamped, default 5)
 *  - when:   digits = "N days ago"; anything else = verbatim date text
 *
 * @param string $raw Raw textarea content.
 * @return array[] List of review rows.
 */
function custom_theme_ar_lines( $raw ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 4 || '' === $parts[0] || '' === $parts[3] ) {
			continue;
		}
		$out[] = array(
			'name'   => sanitize_text_field( $parts[0] ),
			'rating' => min( 5, max( 1, absint( $parts[1] ) ) ),
			'when'   => sanitize_text_field( $parts[2] ),
			'text'   => sanitize_text_field( $parts[3] ),
			'city'   => isset( $parts[4] ) ? sanitize_text_field( $parts[4] ) : '',
		);
	}
	return $out;
}

/**
 * The product's own review rows. `_ct_ar_items` (row array, with a
 * per-row `hidden` flag) is the source of truth; products saved before
 * the row editor existed fall back to the `_ct_ar_reviews` line format,
 * which stays a readable mirror on every save.
 *
 * @param int $product_id Product id.
 * @return array[] Rows with keys name/rating/when/text/city/hidden.
 */
function custom_theme_ar_items( $product_id ) {
	$raw = get_post_meta( $product_id, '_ct_ar_items', true );
	if ( is_array( $raw ) ) {
		$out = array();
		foreach ( $raw as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$out[] = array(
				'name'   => isset( $r['name'] ) ? (string) $r['name'] : '',
				'rating' => min( 5, max( 1, absint( isset( $r['rating'] ) ? $r['rating'] : 5 ) ) ),
				'when'   => isset( $r['when'] ) ? (string) $r['when'] : '',
				'text'   => isset( $r['text'] ) ? (string) $r['text'] : '',
				'city'   => isset( $r['city'] ) ? (string) $r['city'] : '',
				'hidden' => ! empty( $r['hidden'] ) ? 1 : 0,
			);
		}
		return $out;
	}
	$out = custom_theme_ar_lines( get_post_meta( $product_id, '_ct_ar_reviews', true ) );
	foreach ( $out as $i => $r ) {
		$out[ $i ]['hidden'] = 0;
	}
	return $out;
}

/**
 * Lowercase helper — Bangla names need mb_*, ASCII pools don't.
 *
 * @param string $str Input text.
 * @return string
 */
function custom_theme_ar_lower( $str ) {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $str, 'UTF-8' ) : strtolower( (string) $str );
}

/**
 * Stable identity for a review row — used to hide generated rows without
 * depending on their position in the seeded set.
 *
 * @param array $row Review row.
 * @return string
 */
function custom_theme_ar_row_key( $row ) {
	return md5( $row['name'] . '|' . $row['rating'] . '|' . $row['text'] );
}

/**
 * Hidden generated-row keys for a product, flipped for isset() checks.
 *
 * @param int $product_id Product id.
 * @return array
 */
function custom_theme_ar_hidden_map( $product_id ) {
	$raw = get_post_meta( $product_id, '_ct_ar_hidden', true );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	return array_flip( array_map( 'strval', $raw ) );
}

/**
 * Effective review set: all own rows (hidden flag kept) + the generated
 * fill rows (flagged _hidden when suppressed). Shared by the frontend
 * render and the admin preview so both show the identical set.
 *
 * @param int $product_id Product id.
 * @return array {items: own rows, gen: generated rows, min: fill count}
 */
function custom_theme_ar_build( $product_id ) {
	$items = custom_theme_ar_items( $product_id );
	$min   = max( 1, absint( get_theme_mod( 'mironebd_ar_min_fill', 4 ) ) );
	// Approved real (order-verified) reviews sit on top and count toward
	// the fill target — genuine feedback always beats generated lines.
	$real = function_exists( 'custom_theme_rr_real_rows' ) ? custom_theme_rr_real_rows( $product_id ) : array();
	$vis  = $real;
	foreach ( $items as $r ) {
		if ( empty( $r['hidden'] ) ) {
			$vis[] = $r;
		}
	}
	$gen = array();
	if ( count( $vis ) < $min ) {
		$gen = custom_theme_ar_gen_rows( $product_id, $min - count( $vis ), wp_list_pluck( $vis, 'name' ) );
	}
	$hidden = custom_theme_ar_hidden_map( $product_id );
	foreach ( $gen as $i => $r ) {
		if ( isset( $hidden[ custom_theme_ar_row_key( $r ) ] ) ) {
			$gen[ $i ]['_hidden'] = true;
		}
	}
	return array(
		'items' => $items,
		'gen'   => $gen,
		'min'   => $min,
		'real'  => $real,
	);
}

/**
 * Build the visible review list for a product: non-hidden own rows
 * first, then non-hidden generated entries.
 *
 * @param int $product_id Product id.
 * @return array[] Review rows with keys name/rating/when/text/city/variant.
 */
function custom_theme_ar_reviews( $product_id ) {
	$b   = custom_theme_ar_build( $product_id );
	$out = $b['real'];
	foreach ( $b['items'] as $r ) {
		if ( empty( $r['hidden'] ) ) {
			$out[] = $r;
		}
	}
	foreach ( $b['gen'] as $r ) {
		if ( empty( $r['_hidden'] ) ) {
			$out[] = $r;
		}
	}
	return $out;
}

/*
|----------------------------------------------------------------------
| Admin — meta box, row editor + generated preview, save
|----------------------------------------------------------------------
*/

/**
 * Register the meta box.
 */
function custom_theme_ar_meta_box() {
	add_meta_box(
		'ct_auto_reviews',
		__( 'Auto Reviews', 'custom-theme' ),
		'custom_theme_ar_meta_render',
		'product',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'custom_theme_ar_meta_box' );

/**
 * Meta box contents — editable review rows + generated-fill preview.
 *
 * @param WP_Post $post Current product post.
 */
function custom_theme_ar_meta_render( $post ) {
	wp_nonce_field( 'ct_auto_reviews', 'ct_auto_reviews_nonce' );
	$show  = '1' === (string) get_post_meta( $post->ID, '_ct_ar_show', true );
	$build = custom_theme_ar_build( $post->ID );
	?>
	<style>
		.ct-ar-tbl input[type="text"], .ct-ar-tbl input[type="number"] { width: 100%; }
		.ct-ar-tbl td { vertical-align: top; }
		.ct-ar-tbl .ct-ar-num { width: 58px; }
		.ct-ar-tbl .ct-ar-chk { width: 46px; text-align: center; }
		.ct-ar-hint { display: block; margin-top: 3px; font-size: 11px; color: #787c82; }
		.ct-ar-tbl .is-hidden td { opacity: .55; }
	</style>
	<p>
		<label>
			<input type="checkbox" name="ct_ar_show" value="1" <?php checked( $show ); ?>>
			<strong><?php esc_html_e( 'Show the auto-reviews section on this product', 'custom-theme' ); ?></strong>
		</label>
	</p>
	<p class="description">
		<?php esc_html_e( 'Off by default — tick this only after the rows below match this product\'s intent.', 'custom-theme' ); ?>
	</p>
	<?php
	// Customer-submitted reviews (order-verified) — counts + a jump to
	// the native moderation queue. Approval is Comments → Approve.
	if ( function_exists( 'custom_theme_rr_enabled' ) && custom_theme_rr_enabled() ) {
		$rr_pending = (int) get_comments( array( 'post_id' => $post->ID, 'type' => 'review', 'status' => 'hold', 'count' => true ) );
		$rr_live    = (int) get_comments( array( 'post_id' => $post->ID, 'type' => 'review', 'status' => 'approve', 'count' => true ) );
		?>
		<p>
			<strong><?php esc_html_e( 'Customer-submitted reviews:', 'custom-theme' ); ?></strong>
			<?php
			printf(
				/* translators: 1: approved count, 2: pending count */
				esc_html__( '%1$s live · %2$s awaiting approval', 'custom-theme' ),
				esc_html( number_format_i18n( $rr_live ) ),
				esc_html( number_format_i18n( $rr_pending ) )
			);
			?>
			— <a href="<?php echo esc_url( admin_url( 'edit-comments.php?comment_status=moderated&p=' . (int) $post->ID ) ); ?>"><?php esc_html_e( 'Approve in Comments', 'custom-theme' ); ?></a>
		</p>
		<?php
	}
	?>
	<p><strong><?php esc_html_e( 'Reviews for this product', 'custom-theme' ); ?></strong></p>
	<table class="widefat ct-ar-tbl" id="ctArTable">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name', 'custom-theme' ); ?></th>
				<th class="ct-ar-num"><?php esc_html_e( 'Rating', 'custom-theme' ); ?></th>
				<th><?php esc_html_e( 'Date / days ago', 'custom-theme' ); ?></th>
				<th><?php esc_html_e( 'Review text', 'custom-theme' ); ?></th>
				<th class="ct-ar-chk"><?php esc_html_e( 'Hide', 'custom-theme' ); ?></th>
				<th class="ct-ar-chk"><?php esc_html_e( 'Remove', 'custom-theme' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $build['items'] as $i => $r ) : ?>
			<tr <?php echo $r['hidden'] ? 'class="is-hidden"' : ''; ?>>
				<td><input type="text" name="ct_ar_items[<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $r['name'] ); ?>"></td>
				<td class="ct-ar-num"><input type="number" min="1" max="5" name="ct_ar_items[<?php echo (int) $i; ?>][rating]" value="<?php echo esc_attr( $r['rating'] ); ?>"></td>
				<td>
					<input type="text" name="ct_ar_items[<?php echo (int) $i; ?>][when]" value="<?php echo esc_attr( $r['when'] ); ?>">
					<?php $d = custom_theme_ar_when_text( $r['when'] ); ?>
					<?php if ( '' !== $d ) : ?>
					<small class="ct-ar-hint"><?php echo esc_html( $d ); ?></small>
					<?php endif; ?>
				</td>
				<td><input type="text" name="ct_ar_items[<?php echo (int) $i; ?>][text]" value="<?php echo esc_attr( $r['text'] ); ?>"></td>
				<td class="ct-ar-chk"><input type="checkbox" name="ct_ar_items[<?php echo (int) $i; ?>][hidden]" value="1" <?php checked( $r['hidden'] ); ?>></td>
				<td class="ct-ar-chk"><input type="checkbox" name="ct_ar_items[<?php echo (int) $i; ?>][remove]" value="1"></td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button" id="ctArAdd"><?php esc_html_e( 'Add review', 'custom-theme' ); ?></button></p>
	<p class="description">
		<?php esc_html_e( '"Date" accepts a number of days ago (e.g. 4) or any written date (e.g. ১২ নভেম্বর). Hide keeps the row but removes it from the page; Remove deletes it on save. Fewer rows than the fill count are topped up by the generated set below (Customize → Auto Reviews).', 'custom-theme' ); ?>
	</p>
	<hr>
	<p><strong><?php esc_html_e( 'Generated fill', 'custom-theme' ); ?></strong></p>
	<?php if ( $build['gen'] ) : ?>
	<input type="hidden" name="ct_ar_gen_present" value="1">
	<table class="widefat ct-ar-tbl">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name', 'custom-theme' ); ?></th>
				<th class="ct-ar-num"><?php esc_html_e( 'Rating', 'custom-theme' ); ?></th>
				<th><?php esc_html_e( 'Date', 'custom-theme' ); ?></th>
				<th><?php esc_html_e( 'Variant', 'custom-theme' ); ?></th>
				<th><?php esc_html_e( 'Review text', 'custom-theme' ); ?></th>
				<th class="ct-ar-chk"><?php esc_html_e( 'Hide', 'custom-theme' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $build['gen'] as $g ) : ?>
			<tr <?php echo ! empty( $g['_hidden'] ) ? 'class="is-hidden"' : ''; ?>>
				<td><?php echo esc_html( $g['name'] ); ?></td>
				<td class="ct-ar-num"><?php echo esc_html( $g['rating'] ); ?></td>
				<td><?php echo esc_html( custom_theme_ar_when_text( $g['when'] ) ); ?></td>
				<td><?php echo esc_html( isset( $g['variant'] ) ? $g['variant'] : '' ); ?></td>
				<td><?php echo esc_html( $g['text'] ); ?></td>
				<td class="ct-ar-chk"><input type="checkbox" class="ct-ar-gen-hide" name="ct_ar_gen_hide[]" value="<?php echo esc_attr( custom_theme_ar_row_key( $g ) ); ?>" <?php checked( ! empty( $g['_hidden'] ) ); ?>></td>
				<td>
					<button type="button" class="button ct-ar-copy"
						data-name="<?php echo esc_attr( $g['name'] ); ?>"
						data-rating="<?php echo esc_attr( $g['rating'] ); ?>"
						data-when="<?php echo esc_attr( $g['when'] ); ?>"
						data-text="<?php echo esc_attr( $g['text'] ); ?>">
						<?php esc_html_e( 'Copy to my reviews', 'custom-theme' ); ?>
					</button>
				</td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description">
		<?php esc_html_e( 'Seeded per product — identical for every visitor. Hide removes a generated review from the page; "Copy to my reviews" turns one into an editable row and hides the generated original. Changing the shuffle salt produces a new set (older hidden keys simply stop matching).', 'custom-theme' ); ?>
	</p>
	<?php else : ?>
	<p class="description">
		<?php esc_html_e( 'Your own reviews already meet the minimum fill count — nothing is generated for this product.', 'custom-theme' ); ?>
	</p>
	<?php endif; ?>
	<?php
}

/**
 * Row-editor JS — product edit screen only. Mirrors the media-picker
 * pattern in product-landing.php: plain jQuery, no framework.
 *
 * @param string $hook Admin page hook.
 */
function custom_theme_ar_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}
	$js = <<<'JS'
jQuery(function ($) {
	var tbl = $('#ctArTable tbody');
	if (!tbl.length) return;
	function addRow(d) {
		d = d || {};
		var i = tbl.children('tr').length;
		var tr = $('<tr>');
		var txt = function (k, v) {
			return $('<td>').append($('<input>').attr('type', 'text').attr('name', 'ct_ar_items[' + i + '][' + k + ']').val(v || ''));
		};
		tr.append(txt('name', d.name));
		tr.append($('<td class="ct-ar-num">').append($('<input>').attr({ type: 'number', min: 1, max: 5, name: 'ct_ar_items[' + i + '][rating]' }).val(d.rating || 5)));
		tr.append(txt('when', d.when));
		tr.append(txt('text', d.text));
		tr.append($('<td class="ct-ar-chk">').append($('<input>').attr({ type: 'checkbox', name: 'ct_ar_items[' + i + '][hidden]', value: '1' })));
		tr.append($('<td class="ct-ar-chk">').append($('<input>').attr({ type: 'checkbox', name: 'ct_ar_items[' + i + '][remove]', value: '1' })));
		tbl.append(tr);
	}
	$('#ctArAdd').on('click', function (e) {
		e.preventDefault();
		addRow();
	});
	$(document).on('click', '.ct-ar-copy', function (e) {
		e.preventDefault();
		var b = $(this);
		addRow({ name: b.data('name'), rating: b.data('rating'), when: b.data('when'), text: b.data('text') });
		b.closest('tr').find('.ct-ar-gen-hide').prop('checked', true);
	});
});
JS;
	wp_add_inline_script( 'jquery', $js );
}
add_action( 'admin_enqueue_scripts', 'custom_theme_ar_admin_assets' );

/**
 * Save the auto-review meta — capability + nonce before any state change.
 *
 * @param int $post_id Product id.
 */
function custom_theme_ar_save( $post_id ) {
	if ( ! isset( $_POST['ct_auto_reviews_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ct_auto_reviews_nonce'] ) ), 'ct_auto_reviews' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_product', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['ct_ar_items'] ) && is_array( $_POST['ct_ar_items'] ) ) {
		$rows = array();
		foreach ( wp_unslash( $_POST['ct_ar_items'] ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( ! is_array( $row ) || ! empty( $row['remove'] ) ) {
				continue;
			}
			$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			$text = isset( $row['text'] ) ? sanitize_text_field( $row['text'] ) : '';
			if ( '' === $name || '' === $text ) {
				continue;
			}
			$rows[] = array(
				'name'   => $name,
				'rating' => min( 5, max( 1, absint( isset( $row['rating'] ) ? $row['rating'] : 5 ) ) ),
				'when'   => isset( $row['when'] ) ? sanitize_text_field( $row['when'] ) : '',
				'text'   => $text,
				'hidden' => empty( $row['hidden'] ) ? 0 : 1,
			);
		}
		update_post_meta( $post_id, '_ct_ar_items', $rows );
		// Mirror into the legacy line format — readable fallback for
		// products inspected before/without the items meta.
		$lines = array();
		foreach ( $rows as $r ) {
			$lines[] = $r['name'] . ' | ' . $r['rating'] . ' | ' . $r['when'] . ' | ' . $r['text'];
		}
		update_post_meta( $post_id, '_ct_ar_reviews', implode( "\n", $lines ) );
	} elseif ( isset( $_POST['ct_ar_reviews'] ) ) {
		update_post_meta( $post_id, '_ct_ar_reviews', sanitize_textarea_field( wp_unslash( $_POST['ct_ar_reviews'] ) ) );
	}
	// Hidden generated rows — only written when the fill table rendered,
	// so keys survive while fill is inactive on this product.
	if ( isset( $_POST['ct_ar_gen_present'] ) ) {
		$keys = array();
		if ( isset( $_POST['ct_ar_gen_hide'] ) && is_array( $_POST['ct_ar_gen_hide'] ) ) {
			foreach ( wp_unslash( $_POST['ct_ar_gen_hide'] ) as $k ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$k = sanitize_text_field( $k );
				if ( preg_match( '/^[a-f0-9]{32}$/', $k ) ) {
					$keys[] = $k;
				}
			}
		}
		update_post_meta( $post_id, '_ct_ar_hidden', array_values( array_unique( $keys ) ) );
	}
	update_post_meta( $post_id, '_ct_ar_show', isset( $_POST['ct_ar_show'] ) ? '1' : '' );
	// Legacy inverse flag — superseded by _ct_ar_show; cleared on save so
	// an explicit opt-in can never be vetoed by a stale hide flag.
	delete_post_meta( $post_id, '_ct_ar_hide' );
}
add_action( 'woocommerce_process_product_meta', 'custom_theme_ar_save' );

/*
|----------------------------------------------------------------------
| Global pools + deterministic generator
|----------------------------------------------------------------------
*/

/**
 * Bangla display digits — dates/counts read as Bangla. Toggleable so an
 * English-first store keeps ASCII output.
 *
 * @param string $str Input text.
 * @return string
 */
function custom_theme_ar_bn_digits( $str ) {
	if ( ! get_theme_mod( 'mironebd_ar_bn_date', true ) ) {
		return $str;
	}
	return strtr( $str, array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) );
}

/**
 * Render a "when" value into display text: digits become an absolute
 * calendar date (LiteSpeed-frozen relative text ages badly — a cached
 * "২ দিন আগে" still says that next month); other text prints verbatim.
 *
 * @param string $when Raw when value.
 * @return string Display date text.
 */
function custom_theme_ar_when_text( $when ) {
	$when = trim( (string) $when );
	if ( '' === $when ) {
		return '';
	}
	if ( ctype_digit( $when ) ) {
		$ts = time() - absint( $when ) * DAY_IN_SECONDS;
		return date_i18n( get_option( 'date_format' ), $ts );
	}
	return $when;
}

/**
 * Global pool arrays — names and "rating | text" lines from the
 * Customizer. A missing pool just yields an empty array; callers check.
 *
 * @return array
 */
function custom_theme_ar_pools() {
	$names = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) get_theme_mod( 'mironebd_ar_names', custom_theme_ar_default_names() ) ) ) ) );
	$texts = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) get_theme_mod( 'mironebd_ar_texts', custom_theme_ar_default_texts() ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( count( $parts ) < 2 || '' === $parts[1] ) {
			continue;
		}
		$texts[] = array(
			'rating' => min( 5, max( 1, absint( $parts[0] ) ) ),
			'text'   => sanitize_text_field( $parts[1] ),
		);
	}
	return array(
		'names' => $names,
		'texts' => $texts,
	);
}

/**
 * Default name pool — ~80% romanized Banglish + ~20% Bangla script, the
 * mix real BD store reviews carry (merchant edits freely).
 *
 * @return string
 */
function custom_theme_ar_default_names() {
	return "Rahim Ahmed\nSumaiya Akter\nTanvir Hossain\nNusrat Jahan\nMehedi Hasan\nFaria Islam\nSakib Rahman\nSharmin Sultana\nAriful Islam\nMaria Khatun\nImran Hossain\nRumana Parvin\nJahid Hasan\nTania Afrin\nNaim Uddin\nSabbir Ahmed\nরাহিম আহমেদ\nসুমাইয়া আক্তার\nতানভীর হোসেন\nফারিয়া ইসলাম";
}

/**
 * Default review text pool — rating | text, ~80% Banglish/English and
 * ~20% Bangla, weighted toward 5/4 stars like a real distribution
 * (merchant edits freely). Keep rating digits ASCII — the parser uses
 * absint().
 *
 * @return string
 */
function custom_theme_ar_default_texts() {
	return "5 | Product ta sotti darun, daam er tulonay quality onek valo.\n5 | Order er 2 diner moddhe delivery peyechi, packaging o valo chilo.\n4 | Valo product, chobir sathe mil ache. Delivery ektu late hoise.\n5 | {product} niye khub satisfied, sobaike recommend korbo.\n5 | Cash on delivery e niyechi, original product peyechi.\n4 | Motamuti valo, ei daame aro valo pawa kothin.\n5 | Ageo ekhan theke kinechi, quality consistent thake.\n4 | Product valo kintu color chobir cheye ektu light.\n5 | Gift hisebe niyechilam, khub pochondo hoise. Thank you!\n3 | Product thik ache, tobe delivery charge ektu beshi laglo.\n5 | {variant} ta niyechi — perfect fit, quality top class.\n5 | WhatsApp e confirm korechilam, khub taratari delivery diyeche.\n5 | প্রোডাক্টটা সত্যিই দারুণ, ধন্যবাদ।\n4 | ভালো অভিজ্ঞতা হয়েছে, আবার কিনবো।\n5 | ডেলিভারি অনেক দ্রুত পেয়েছি, প্যাকেজিং চমৎকার।";
}

/**
 * Seeded pick — deterministic index into an array, advanced per call so
 * consecutive picks differ without reseeding.
 *
 * @param array $arr Source array.
 * @return mixed|null
 */
function custom_theme_ar_pick( $arr ) {
	if ( ! $arr ) {
		return null;
	}
	return $arr[ mt_rand( 0, count( $arr ) - 1 ) ];
}

/**
 * Generated fill rows for a product — deterministic seed (product id +
 * merchant salt), so two products never share a set and a merchant can
 * reshuffle by changing the salt. Names and name+text pairs stay unique
 * inside the set (a small pool may force a name repeat, never a repeated
 * name+text pair while alternatives exist).
 *
 * @param int   $product_id    Product id.
 * @param int   $need          How many rows to generate.
 * @param array $exclude_names Own-row names — generated rows skip these.
 * @return array[] Rows with keys name/rating/when/text/city/variant.
 */
function custom_theme_ar_gen_rows( $product_id, $need, $exclude_names = array() ) {
	$need = (int) $need;
	if ( $need < 1 ) {
		return array();
	}
	$pools = custom_theme_ar_pools();
	if ( ! $pools['names'] || ! $pools['texts'] ) {
		return array();
	}
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return array();
	}

	mt_srand( crc32( (int) $product_id . '|' . (string) get_theme_mod( 'mironebd_ar_salt', '1' ) ) );

	$window     = max( 1, absint( get_theme_mod( 'mironebd_ar_days', 60 ) ) );
	$used_txt   = array();
	$used_nidx  = array();
	$used_pairs = array();
	$blocked    = array();
	foreach ( $exclude_names as $n ) {
		$blocked[ custom_theme_ar_lower( $n ) ] = true;
	}
	$gen = array();

	// Bounded attempts — a pool where EVERY line uses {variant} on a
	// simple product, or too few names, would otherwise retry forever.
	$attempts  = 0;
	$max_tries = $need * 6 + 10;
	while ( count( $gen ) < $need && $attempts < $max_tries ) {
		$attempts++;
		// Prefer unused text lines so generated reviews don't repeat.
		$avail = array_diff_key( $pools['texts'], $used_txt );
		if ( ! $avail ) {
			$used_txt = array();
			$avail    = $pools['texts'];
		}
		$keys              = array_keys( $avail );
		$tidx              = $keys[ mt_rand( 0, count( $keys ) - 1 ) ];
		$trow              = $avail[ $tidx ];
		$used_txt[ $tidx ] = true;

		// {variant} — pick an attribute value on variable products so the
		// line reads like the buyer actually chose one ("Variant: কালো").
		$variant = '';
		if ( get_theme_mod( 'mironebd_ar_variant', true ) && $product->is_type( 'variable' ) ) {
			$attrs = $product->get_attributes();
			if ( $attrs ) {
				$attr = custom_theme_ar_pick( array_values( $attrs ) );
				$opts = $attr && $attr->get_options() ? $attr->get_options() : array();
				$opt  = custom_theme_ar_pick( $opts );
				if ( $opt ) {
					$variant = $attr->is_taxonomy() ? ( ( $t = get_term( $opt ) ) && ! is_wp_error( $t ) ? $t->name : $opt ) : $opt;
				}
			}
		}
		// No variant to name → skip texts built around {variant}; a blank
		// substitution would read " টা নিয়েছি".
		if ( '' === $variant && false !== strpos( $trow['text'], '{variant}' ) ) {
			continue;
		}

		// Prefer unused names so one product never repeats a reviewer.
		$avail_n = array_diff_key( $pools['names'], $used_nidx );
		if ( ! $avail_n ) {
			$used_nidx = array();
			$avail_n   = $pools['names'];
		}
		$nkeys = array_keys( $avail_n );
		$nidx  = $nkeys[ mt_rand( 0, count( $nkeys ) - 1 ) ];
		$name  = $avail_n[ $nidx ];

		// Skip names the merchant's own rows already use, and any
		// name+text pair already emitted for this product.
		if ( isset( $blocked[ custom_theme_ar_lower( $name ) ] ) || isset( $used_pairs[ $nidx . '|' . $tidx ] ) ) {
			continue;
		}
		$used_nidx[ $nidx ]            = true;
		$used_pairs[ $nidx . '|' . $tidx ] = true;

		$text = str_replace(
			array( '{product}', '{variant}' ),
			array( $product->get_name(), $variant ? $variant : '' ),
			$trow['text']
		);

		$gen[] = array(
			'name'    => $name,
			'rating'  => $trow['rating'],
			'when'    => (string) mt_rand( 2, $window ),
			'text'    => $text,
			'variant' => $variant,
		);
	}
	mt_srand(); // Reseed — never leak our deterministic state downstream.

	return $gen;
}

/*
|----------------------------------------------------------------------
| Front-end render
|----------------------------------------------------------------------
*/

/**
 * Star bar — gradient-clipped glyphs, no icon font needed.
 *
 * @param int $rating 1–5.
 */
function custom_theme_ar_stars( $rating ) {
	$pct = min( 100, max( 0, $rating ) ) / 5 * 100;
	printf(
		'<span class="ct-ar-stars" aria-hidden="true"><span class="ct-ar-stars-fill" style="width:%s%%">&#9733;&#9733;&#9733;&#9733;&#9733;</span><span class="ct-ar-stars-base">&#9733;&#9733;&#9733;&#9733;&#9733;</span></span>',
		esc_attr( $pct )
	);
}

/**
 * Avatar initial — first character (Bangla-aware) on a seeded palette bg.
 *
 * @param string $name Reviewer name.
 * @param int    $i    Review index — varies the palette pick.
 */
function custom_theme_ar_avatar( $name, $i ) {
	$palette = array( '#ff9b05', '#1a1a1a', '#2ecc71', '#3498db', '#8e44ad', '#e67e22', '#16a085', '#d5222b' );
	$initial = function_exists( 'mb_substr' ) ? mb_substr( trim( $name ), 0, 1 ) : substr( trim( $name ), 0, 1 );
	$bg      = $palette[ abs( crc32( $name . $i ) ) % count( $palette ) ];
	printf(
		'<span class="ct-ar-avatar" style="background:%s" aria-hidden="true">%s</span>',
		esc_attr( $bg ),
		esc_html( $initial )
	);
}

/**
 * Rating summary — stars + average + count, shared by the inline head,
 * the drawer trigger bar and the drawer head.
 *
 * @param float $avg   Average rating.
 * @param int   $total Review count.
 */
function custom_theme_ar_summary( $avg, $total ) {
	?>
	<span class="ct-ar-summary">
		<?php custom_theme_ar_stars( (int) round( $avg ) ); ?>
		<strong class="ct-ar-avg"><?php echo esc_html( custom_theme_ar_bn_digits( number_format_i18n( $avg, 1 ) ) ); ?></strong>
		<span class="ct-ar-count">(<?php echo esc_html( custom_theme_ar_bn_digits( number_format_i18n( $total ) ) ); ?>)</span>
	</span>
	<?php
}

/**
 * Single review card — shared by the inline grid and the drawer list.
 *
 * @param array $r      Review row (name/rating/when/text/city/variant).
 * @param int   $i      Card index — varies the avatar palette pick.
 * @param bool  $verify Show the "Verified Purchase" badge.
 */
function custom_theme_ar_item( $r, $i, $verify ) {
	?>
	<article class="ct-ar-item">
		<header class="ct-ar-meta">
			<?php custom_theme_ar_avatar( $r['name'], $i ); ?>
			<span class="ct-ar-who">
				<strong><?php echo esc_html( $r['name'] ); ?></strong>
				<?php if ( $verify ) : ?>
				<em class="ct-ar-verified"><?php esc_html_e( 'Verified Purchase', 'custom-theme' ); ?></em>
				<?php endif; ?>
			</span>
			<?php custom_theme_ar_stars( (int) $r['rating'] ); ?>
		</header>
		<p class="ct-ar-text"><?php echo esc_html( $r['text'] ); ?></p>
		<footer class="ct-ar-foot">
			<?php
			$bits = array();
			if ( ! empty( $r['variant'] ) ) {
				/* translators: %s: chosen variation label */
				$bits[] = sprintf( __( 'Variant: %s', 'custom-theme' ), $r['variant'] );
			}
			$d = custom_theme_ar_when_text( $r['when'] );
			if ( '' !== $d ) {
				$bits[] = $d;
			}
			echo esc_html( implode( ' · ', $bits ) );
			?>
		</footer>
	</article>
	<?php
}

/**
 * Section renderer — drawer mode shows a compact rating bar that opens
 * the reviews in a slide-up bottom sheet; inline keeps the old full
 * grid under the product (Customizer → Auto Reviews → "Review display
 * style").
 */
function custom_theme_ar_render() {
	if ( ! custom_theme_ar_enabled() || ! is_product() ) {
		return;
	}
	// Opt-in per product — the section only renders once the merchant has
	// reviewed the rows and ticked "Show" on the edit screen.
	if ( '1' !== (string) get_post_meta( get_the_ID(), '_ct_ar_show', true ) ) {
		return;
	}
	$reviews = custom_theme_ar_reviews( get_the_ID() );
	if ( ! $reviews ) {
		return;
	}

	$total   = count( $reviews );
	$sum     = array_sum( wp_list_pluck( $reviews, 'rating' ) );
	$avg     = round( $sum / $total, 1 );
	$title   = get_theme_mod( 'mironebd_ar_title', __( 'Customer Reviews', 'custom-theme' ) );
	$verify  = get_theme_mod( 'mironebd_ar_verified', true );
	$rr_on   = function_exists( 'custom_theme_rr_enabled' ) && custom_theme_rr_enabled();
	$display = get_theme_mod( 'mironebd_ar_display', 'drawer' );
	if ( ! in_array( $display, array( 'drawer', 'inline' ), true ) ) {
		$display = 'drawer';
	}
	?>
	<section class="ct-ar ct-ar--<?php echo esc_attr( $display ); ?>" id="ctAutoReviews">
		<?php if ( 'drawer' === $display ) : ?>
		<button type="button" class="ct-ar-trigger" aria-expanded="false" aria-controls="ctArDrawer">
			<span class="ct-ar-trigger-main">
				<span class="ct-ar-title"><?php echo esc_html( $title ); ?></span>
				<?php custom_theme_ar_summary( $avg, $total ); ?>
			</span>
			<span class="ct-ar-chev" aria-hidden="true">&#8250;</span>
		</button>
		<div class="ct-ar-drawer" id="ctArDrawer">
			<div class="ct-ar-panel" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $title ); ?>">
				<div class="ct-ar-grip" aria-hidden="true"></div>
				<div class="ct-ar-drawer-head">
					<span class="ct-ar-drawer-title"><?php echo esc_html( $title ); ?></span>
					<button type="button" class="ct-ar-drawer-close" aria-label="<?php esc_attr_e( 'Close', 'custom-theme' ); ?>">&times;</button>
				</div>
				<div class="ct-ar-drawer-body">
					<div class="ct-ar-drawer-summary"><?php custom_theme_ar_summary( $avg, $total ); ?></div>
					<div class="ct-ar-list">
						<?php foreach ( $reviews as $i => $r ) : ?>
							<?php custom_theme_ar_item( $r, $i, $verify ); ?>
						<?php endforeach; ?>
					</div>
				</div>
				<?php if ( $rr_on ) : ?>
				<div class="ct-ar-drawer-foot">
					<button type="button" class="ct-rr-open"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_btn', __( 'Write a review', 'custom-theme' ) ) ); ?></button>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php else : ?>
		<div class="ct-ar-head">
			<h2 class="ct-ar-title"><?php echo esc_html( $title ); ?></h2>
			<?php custom_theme_ar_summary( $avg, $total ); ?>
			<?php if ( $rr_on ) : ?>
			<button type="button" class="ct-rr-open"><?php echo esc_html( get_theme_mod( 'mironebd_ar_wr_btn', __( 'Write a review', 'custom-theme' ) ) ); ?></button>
			<?php endif; ?>
		</div>
		<div class="ct-ar-grid">
			<?php foreach ( $reviews as $i => $r ) : ?>
				<?php custom_theme_ar_item( $r, $i, $verify ); ?>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<?php
		if ( $rr_on ) {
			custom_theme_rr_modal( get_the_ID() );
		}
		?>
	</section>
	<?php
}
add_action( 'woocommerce_after_single_product_summary', 'custom_theme_ar_render', 5 );

/*
|----------------------------------------------------------------------
| Products list column — coverage at a glance
|----------------------------------------------------------------------
*/

/**
 * Add the "Auto reviews" column.
 *
 * @param array $columns Admin columns.
 * @return array
 */
function custom_theme_ar_column( $columns ) {
	$columns['ct_ar'] = __( 'Auto reviews', 'custom-theme' );
	return $columns;
}
add_filter( 'manage_edit-product_columns', 'custom_theme_ar_column' );

/**
 * Column value — configured review count, hidden flag, or dash.
 *
 * @param string $column  Column key.
 * @param int    $post_id Product id.
 */
function custom_theme_ar_column_val( $column, $post_id ) {
	if ( 'ct_ar' !== $column ) {
		return;
	}
	if ( '1' !== (string) get_post_meta( $post_id, '_ct_ar_show', true ) ) {
		echo '<span style="color:#b32d2e;" title="' . esc_attr__( 'Auto reviews off on this product — tick "Show" on the edit screen', 'custom-theme' ) . '">&times;</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}
	$n = count( custom_theme_ar_items( $post_id ) );
	echo $n ? '<strong>' . esc_html( $n ) . '</strong>' : '<span style="color:#c3c4c7;">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'manage_product_posts_custom_column', 'custom_theme_ar_column_val', 10, 2 );
