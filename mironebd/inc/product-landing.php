<?php
/**
 * Product Landing module — landing-page-style conversion layer on single
 * product pages, keeping the real product URL (and every WC/Meta funnel
 * event) intact.
 *
 *  - Per-product "Customer review screenshots" gallery (meta box, wp.media
 *    picker) rendered as a swipeable carousel + tap-to-zoom lightbox.
 *  - Per-product key-features checklist in the summary.
 *  - Delivery charge chip under the buy buttons (reuses QO rates).
 *  - Mobile tabs→accordion body class.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Review screenshot attachment ids for a product.
 *
 * @param int $product_id Product id.
 * @return int[]
 */
function custom_theme_pl_review_ids( $product_id ) {
	$raw = (string) get_post_meta( $product_id, '_ct_review_shots', true );
	$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
	return array_values( $ids );
}

/**
 * Parse a merchant-pasted YouTube URL into a video ID. Accepts watch?v=,
 * youtu.be/, /shorts/, /embed/, /live/, /v/ links and a raw 11-char ID;
 * anything else returns ''.
 *
 * @param string $raw Pasted URL or ID.
 * @return string 11-char video ID or empty string.
 */
function custom_theme_pl_video_id( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $raw ) ) {
		return $raw;
	}
	$parts = wp_parse_url( $raw );
	if ( empty( $parts['host'] ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	$path = isset( $parts['path'] ) ? $parts['path'] : '';
	$id   = '';
	if ( 'youtu.be' === $host || 'www.youtu.be' === $host ) {
		$id = trim( $path, '/' );
	} elseif ( preg_match( '/(^|\.)(youtube\.com|youtube-nocookie\.com)$/', $host ) ) {
		if ( isset( $parts['query'] ) ) {
			wp_parse_str( $parts['query'], $q );
			if ( ! empty( $q['v'] ) ) {
				$id = (string) $q['v'];
			}
		}
		if ( '' === $id && preg_match( '#^/(embed|shorts|live|v)/([A-Za-z0-9_-]{11})#', $path, $m ) ) {
			$id = $m[2];
		}
	}
	return preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ? $id : '';
}

/*
|----------------------------------------------------------------------
| Admin — "Landing Content" meta box on the product edit screen
|----------------------------------------------------------------------
*/

/**
 * Register the meta box.
 */
function custom_theme_pl_meta_box() {
	add_meta_box(
		'ct_product_landing',
		__( 'Landing Content — Reviews & Features', 'custom-theme' ),
		'custom_theme_pl_meta_render',
		'product',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'custom_theme_pl_meta_box' );

/**
 * Meta box contents: screenshot picker + key-features textarea.
 *
 * @param WP_Post $post Current product post.
 */
function custom_theme_pl_meta_render( $post ) {
	wp_nonce_field( 'ct_product_landing', 'ct_product_landing_nonce' );
	$shots    = (string) get_post_meta( $post->ID, '_ct_review_shots', true );
	$ids      = custom_theme_pl_review_ids( $post->ID );
	$features = (string) get_post_meta( $post->ID, '_ct_key_features', true );
	$vid      = (string) get_post_meta( $post->ID, '_ct_video_id', true );
	$vurl     = '' !== $vid ? 'https://www.youtube.com/watch?v=' . $vid : '';
	?>
	<style>
		.ct-rev-thumbs { display: flex; flex-wrap: wrap; gap: 8px; margin: 6px 0 10px; }
		.ct-rev-thumb { position: relative; width: 64px; height: 64px; border: 1px solid #c3c4c7; border-radius: 4px; overflow: hidden; }
		.ct-rev-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
		.ct-rev-remove { position: absolute; top: 0; right: 0; width: 18px; height: 18px; border: 0; background: rgba(0,0,0,.65); color: #fff; font-size: 13px; line-height: 18px; cursor: pointer; padding: 0; }
	</style>
	<p><strong><?php esc_html_e( 'Customer review screenshots', 'custom-theme' ); ?></strong></p>
	<div class="ct-rev-thumbs">
		<?php
		foreach ( $ids as $aid ) :
			$thumb = wp_get_attachment_image_url( $aid, 'thumbnail' );
			if ( ! $thumb ) {
				continue;
			}
			?>
		<span class="ct-rev-thumb" data-id="<?php echo esc_attr( $aid ); ?>">
			<img src="<?php echo esc_url( $thumb ); ?>" alt="">
			<button type="button" class="ct-rev-remove" aria-label="<?php esc_attr_e( 'Remove', 'custom-theme' ); ?>">&times;</button>
		</span>
		<?php endforeach; ?>
	</div>
	<input type="hidden" name="ct_review_shots" id="ctReviewShots" value="<?php echo esc_attr( $shots ); ?>">
	<button type="button" class="button" id="ctRevAdd"><?php esc_html_e( 'Add screenshots', 'custom-theme' ); ?></button>
	<p class="description">
		<?php esc_html_e( 'Screenshots of real customer reviews / delivery proof. They show as a swipeable carousel on this product page. Leave empty to hide the section.', 'custom-theme' ); ?>
	</p>
	<hr>
	<p><strong><?php esc_html_e( 'Key features', 'custom-theme' ); ?></strong></p>
	<textarea name="ct_key_features" class="widefat" rows="4" placeholder="<?php esc_attr_e( 'One feature per line — shown as a checklist above the buy buttons.', 'custom-theme' ); ?>"><?php echo esc_textarea( $features ); ?></textarea>
	<p class="description">
		<?php esc_html_e( 'One feature per line. For a bold title + small description use a pipe: Fits 17.6" laptop | Extra-padded shock-absorbing compartment', 'custom-theme' ); ?>
	</p>
	<hr>
	<p><strong><?php esc_html_e( 'YouTube video URL', 'custom-theme' ); ?></strong></p>
	<input type="url" name="ct_video_url" class="widefat" value="<?php echo esc_attr( $vurl ); ?>" placeholder="https://www.youtube.com/watch?v=...">
	<p class="description">
		<?php esc_html_e( 'Paste any YouTube link (watch, youtu.be, Shorts, embed, live) — only the video ID is stored. Shows as a play-card on this product page; the player loads only when the customer taps play, so the page stays light. Empty = no card.', 'custom-theme' ); ?>
	</p>
	<?php
}

/**
 * Per-product price hook — lives in Product data → Inventory (the one tab
 * every product type renders, including variable products which have no
 * General tab), so each product can carry its own offer line ("Big Blast"
 * on one, "New Arrival" on another). Saved by custom_theme_pl_save via the
 * same ct_price_hook POST name.
 */
function custom_theme_pl_price_hook_field() {
	woocommerce_wp_text_input(
		array(
			'id'          => 'ct_price_hook',
			'label'       => __( 'Price hook text', 'custom-theme' ),
			'placeholder' => __( 'e.g. Big Blast — order today!', 'custom-theme' ),
			'desc_tip'    => true,
			'description' => __( 'Short offer line shown right beside this product\'s price. Empty = the global Customizer text applies; empty global = nothing shows.', 'custom-theme' ),
			'value'       => (string) get_post_meta( get_the_ID(), '_ct_price_hook', true ),
		)
	);
}
add_action( 'woocommerce_product_options_sku', 'custom_theme_pl_price_hook_field' );

/**
 * Products list column — shows the hook each product carries so the
 * merchant can see per-product coverage across the catalog at a glance.
 *
 * @param array $columns Existing admin columns.
 * @return array
 */
function custom_theme_pl_hook_column( $columns ) {
	$columns['ct_price_hook'] = __( 'Price hook', 'custom-theme' );
	return $columns;
}
add_filter( 'manage_edit-product_columns', 'custom_theme_pl_hook_column' );

/**
 * Column value — the per-product hook, "(global)" when it falls back to the
 * Customizer text, or a dash when neither is set.
 *
 * @param string $column  Column key.
 * @param int    $post_id Product id.
 */
function custom_theme_pl_hook_column_val( $column, $post_id ) {
	if ( 'ct_price_hook' !== $column ) {
		return;
	}
	$val = (string) get_post_meta( $post_id, '_ct_price_hook', true );
	if ( '' !== $val ) {
		echo esc_html( $val );
		return;
	}
	$global = trim( (string) get_theme_mod( 'mironebd_sp_price_hook', '' ) );
	echo '' !== $global ? '<span style="color:#787c82;">(' . esc_html( $global ) . ')</span>' : '<span style="color:#c3c4c7;">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'manage_product_posts_custom_column', 'custom_theme_pl_hook_column_val', 10, 2 );

/**
 * Media picker JS — product edit screen only.
 *
 * @param string $hook Admin page hook.
 */
function custom_theme_pl_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media();
	$js = <<<'JS'
jQuery(function ($) {
	var frame;
	$('#ctRevAdd').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({
				title: 'Select review screenshots',
				button: { text: 'Use these screenshots' },
				multiple: true,
				library: { type: 'image' }
			});
			frame.on('select', function () {
				var input = document.getElementById('ctReviewShots');
				var ids = input.value ? input.value.split(',') : [];
				frame.state().get('selection').each(function (att) {
					var a = att.toJSON();
					var id = String(a.id);
					if (ids.indexOf(id) !== -1) return;
					ids.push(id);
					var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
					$('.ct-rev-thumbs').append(
						'<span class="ct-rev-thumb" data-id="' + id + '">' +
						'<img src="' + url + '" alt="">' +
						'<button type="button" class="ct-rev-remove" aria-label="Remove">&times;</button></span>'
					);
				});
				input.value = ids.join(',');
			});
		}
		frame.open();
	});
	$(document).on('click', '.ct-rev-remove', function () {
		var t = $(this).closest('.ct-rev-thumb');
		var input = document.getElementById('ctReviewShots');
		var keep = input.value.split(',').filter(function (v) { return v && v !== String(t.data('id')); });
		input.value = keep.join(',');
		t.remove();
	});
});
JS;
	wp_add_inline_script( 'jquery', $js );
}
add_action( 'admin_enqueue_scripts', 'custom_theme_pl_admin_assets' );

/**
 * Save the landing meta — runs inside WC's product save which already
 * verifies its own nonce; ours adds the capability + nonce check the
 * theme contract requires on admin state changes.
 *
 * @param int $post_id Product id.
 */
function custom_theme_pl_save( $post_id ) {
	if ( ! isset( $_POST['ct_product_landing_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ct_product_landing_nonce'] ) ), 'ct_product_landing' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_product', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['ct_review_shots'] ) ) {
		$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ct_review_shots'] ) ) ) ) );
		update_post_meta( $post_id, '_ct_review_shots', implode( ',', $ids ) );
	}
	if ( isset( $_POST['ct_key_features'] ) ) {
		update_post_meta( $post_id, '_ct_key_features', sanitize_textarea_field( wp_unslash( $_POST['ct_key_features'] ) ) );
	}
	if ( isset( $_POST['ct_price_hook'] ) ) {
		update_post_meta( $post_id, '_ct_price_hook', sanitize_text_field( wp_unslash( $_POST['ct_price_hook'] ) ) );
	}
	if ( isset( $_POST['ct_video_url'] ) ) {
		$raw_url = sanitize_text_field( wp_unslash( $_POST['ct_video_url'] ) );
		$vid     = custom_theme_pl_video_id( $raw_url );
		if ( '' !== $vid ) {
			update_post_meta( $post_id, '_ct_video_id', $vid );
			// Only an explicit /shorts/ path proves a vertical video —
			// the bare 11-char ID carries no aspect information.
			if ( false !== strpos( $raw_url, '/shorts/' ) ) {
				update_post_meta( $post_id, '_ct_video_v', '1' );
			} else {
				delete_post_meta( $post_id, '_ct_video_v' );
			}
		} else {
			delete_post_meta( $post_id, '_ct_video_id' );
			delete_post_meta( $post_id, '_ct_video_v' );
		}
	}
}
add_action( 'woocommerce_process_product_meta', 'custom_theme_pl_save' );

/*
|----------------------------------------------------------------------
| Front-end — landing elements on the single product page
|----------------------------------------------------------------------
*/

/**
 * Key features checklist — after the excerpt, before the add-to-cart form.
 */
function custom_theme_pl_features() {
	if ( ! is_product() || ! get_theme_mod( 'mironebd_pl_features', true ) ) {
		return;
	}
	$raw = (string) get_post_meta( get_the_ID(), '_ct_key_features', true );
	if ( '' === trim( $raw ) ) {
		return;
	}
	$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ) ) );
	if ( ! $lines ) {
		return;
	}
	// Collapsible dropdown — opens on click, auto-closes on outside click
	// (same model as the header browse-categories menu).
	echo '<div class="ct-features-wrap">';
	printf(
		'<button type="button" class="ct-features-toggle"><span>%s</span><span class="ct-acc-chev" aria-hidden="true"></span></button>',
		esc_html( get_theme_mod( 'mironebd_pl_feat_title', __( 'Key Features', 'custom-theme' ) ) )
	);
	echo '<ul class="ct-features" hidden>';
	foreach ( $lines as $line ) {
		// "Title | description" — pipe makes a bold title + small sub-text;
		// a plain line stays a simple bullet.
		$parts = explode( '|', $line, 2 );
		$title = trim( $parts[0] );
		$desc  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
		echo '<li><span class="ct-feat-tick">&#10003;</span><span class="ct-feat-body"><strong>' . esc_html( $title ) . '</strong>';
		if ( '' !== $desc ) {
			echo '<small>' . esc_html( $desc ) . '</small>';
		}
		echo '</span></li>';
	}
	echo '</ul></div>';
}
add_action( 'woocommerce_after_add_to_cart_form', 'custom_theme_pl_features', 25 );

/**
 * Delivery charge chip — live rates from the QO delivery settings, shown
 * under the buy buttons so the customer sees the charge before ordering.
 */
function custom_theme_pl_delivery_chip() {
	if ( ! is_product() || ! get_theme_mod( 'mironebd_pl_delivery_chip', true ) ) {
		return;
	}
	if ( ! function_exists( 'custom_theme_qo_delivery_options' ) ) {
		return;
	}
	$opts = custom_theme_qo_delivery_options();
	if ( ! $opts ) {
		return;
	}
	echo '<div class="ct-delivery-chip">';
	foreach ( $opts as $d ) {
		echo '<span class="ct-dc">' . esc_html( $d['label'] ) . ' — <span class="ct-dc-amt">';
		echo $d['amount'] > 0 ? wp_kses_post( wc_price( $d['amount'] ) ) : esc_html__( 'Free', 'custom-theme' );
		echo '</span></span>';
	}
	echo '</div>';
}
add_action( 'woocommerce_after_add_to_cart_form', 'custom_theme_pl_delivery_chip', 20 );

/**
 * Review screenshot carousel — full width between the summary and the
 * tabs (true landing position; on mobile it sits right after the order
 * area). Renders nothing when the product has no screenshots.
 */
function custom_theme_pl_reviews() {
	if ( ! is_product() || ! get_theme_mod( 'mironebd_pl_reviews', true ) ) {
		return;
	}
	$ids = custom_theme_pl_review_ids( get_the_ID() );
	if ( ! $ids ) {
		return;
	}
	$multi = count( $ids ) > 1;
	?>
	<section class="ct-reviews" id="ctReviews">
		<div class="ct-reviews-head">
			<h2 class="ct-reviews-title"><?php echo esc_html( get_theme_mod( 'mironebd_pl_rev_title', __( 'Customer Reviews', 'custom-theme' ) ) ); ?></h2>
			<?php if ( $multi ) : ?>
			<div class="ct-carousel-nav">
				<button type="button" class="ct-carousel-prev" aria-label="<?php esc_attr_e( 'Previous reviews', 'custom-theme' ); ?>">&#8249;</button>
				<button type="button" class="ct-carousel-next" aria-label="<?php esc_attr_e( 'Next reviews', 'custom-theme' ); ?>">&#8250;</button>
			</div>
			<?php endif; ?>
		</div>
		<div class="ct-carousel">
			<?php
			foreach ( $ids as $aid ) :
				$full = wp_get_attachment_image_url( $aid, 'full' );
				if ( ! $full ) {
					continue;
				}
				?>
			<figure class="ct-carousel-slide">
				<a href="<?php echo esc_url( $full ); ?>" class="ct-lb-open">
					<?php echo wp_get_attachment_image( $aid, 'medium_large', false, array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			</figure>
			<?php endforeach; ?>
		</div>
		<?php if ( $multi ) : ?>
		<div class="ct-carousel-dots"></div>
		<?php endif; ?>
		<?php if ( get_theme_mod( 'mironebd_pl_repeat_cta', true ) ) : ?>
		<div class="ct-reviews-cta">
			<button type="button" class="ct-repeat-cta"><?php echo esc_html( get_theme_mod( 'mironebd_pl_cta_text', __( 'Order Now', 'custom-theme' ) ) ); ?></button>
		</div>
		<?php endif; ?>
	</section>
	<?php
}
add_action( 'woocommerce_after_single_product_summary', 'custom_theme_pl_reviews', 4 );

/**
 * Accordion-mode body class for product tabs (JS/CSS take over below the
 * mobile breakpoint; desktop keeps native WC tabs) + the variation-button
 * flag that turns attribute dropdowns into tappable pill buttons.
 *
 * @param array $classes Body classes.
 * @return array
 */
function custom_theme_pl_body_class( $classes ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return $classes;
	}
	if ( get_theme_mod( 'mironebd_pl_accordion_tabs', true ) ) {
		$classes[] = 'ct-tabs-accordion';
	}
	if ( get_theme_mod( 'mironebd_pl_variation_buttons', true ) ) {
		$classes[] = 'ct-var-btns';
	}
	return $classes;
}
add_filter( 'body_class', 'custom_theme_pl_body_class' );

/**
 * Touch-friendly form polish — bigger inputs, styled delivery choices,
 * prominent submit on the product + checkout forms.
 *
 * @param array $classes Body classes.
 * @return array
 */
function custom_theme_pl_form_polish_class( $classes ) {
	if ( ! get_theme_mod( 'mironebd_form_polish', true ) ) {
		return $classes;
	}
	if ( ( function_exists( 'is_product' ) && is_product() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		$classes[] = 'ct-form-polish';
	}
	return $classes;
}
add_filter( 'body_class', 'custom_theme_pl_form_polish_class' );

/**
 * Product video card — YouTube facade. Page load renders only the static
 * ytimg thumbnail + play overlay (one lazy ~25KB image, zero YouTube JS);
 * main.js injects the youtube-nocookie iframe into a modal on click, so a
 * raw embed's ~500KB+ third-party cost never hits the page. The anchor is
 * the no-JS fallback — opens the watch page in a new tab.
 * Shorts links get data-vertical="1" (flag set at save time from the
 * /shorts/ path) so main.js gives the drawer a portrait 9:16 frame.
 *
 * Hooked to both placements; current_filter() picks the one the merchant
 * selected in Customizer (mironebd_pl_video_pos). The "gallery" slot runs
 * at woocommerce_after_single_product_summary:3 — right after the floated
 * .summary column closes, still inside div.product. It CANNOT sit before
 * the summary: div.images is a left float and .summary a right float, so
 * an in-flow card between them forces the summary's top below the whole
 * gallery column (huge right-side gap on desktop). Rendering it after
 * the summary lets clear:left park it under the images column instead.
 * woocommerce_product_thumbnails would land INSIDE the flexslider strip
 * (9200px-wide, viewport-clipped) where the card renders invisible.
 */
function custom_theme_pl_video_card() {
	if ( ! is_product() || ! get_theme_mod( 'mironebd_pl_video', true ) ) {
		return;
	}
	$pos = get_theme_mod( 'mironebd_pl_video_pos', 'summary' );
	if ( ( 'woocommerce_after_add_to_cart_form' === current_filter() && 'summary' !== $pos )
		|| ( 'woocommerce_after_single_product_summary' === current_filter() && 'gallery' !== $pos ) ) {
		return;
	}
	$vid = (string) get_post_meta( get_the_ID(), '_ct_video_id', true );
	if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $vid ) ) {
		return;
	}
	$label = trim( (string) get_theme_mod( 'mironebd_pl_video_label', __( 'Watch product video', 'custom-theme' ) ) );
	$sub   = trim( (string) get_theme_mod( 'mironebd_pl_video_sub', __( 'Tap to play', 'custom-theme' ) ) );
	$vert  = (bool) get_post_meta( get_the_ID(), '_ct_video_v', true );
	?>
	<div class="ct-video-card ct-vpos-<?php echo esc_attr( $pos ); ?>">
		<a class="ct-video-open ct-video-chip" href="https://www.youtube.com/watch?v=<?php echo esc_attr( $vid ); ?>" data-vid="<?php echo esc_attr( $vid ); ?>"<?php echo $vert ? ' data-vertical="1"' : ''; ?> target="_blank" rel="noopener">
			<span class="ct-vc-thumb">
				<img src="https://i.ytimg.com/vi/<?php echo esc_attr( $vid ); ?>/mqdefault.jpg" width="320" height="180" loading="lazy" alt="<?php echo esc_attr( $label ); ?>">
				<span class="ct-vc-play" aria-hidden="true"></span>
			</span>
			<span class="ct-vc-text">
				<strong><?php echo mironebd_icon( 'youtube' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $label ); ?></strong>
				<?php if ( '' !== $sub ) : ?>
				<small><?php echo esc_html( $sub ); ?></small>
				<?php endif; ?>
			</span>
			<span class="ct-vc-chev" aria-hidden="true"><?php echo mironebd_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</a>
	</div>
	<?php
}
add_action( 'woocommerce_after_add_to_cart_form', 'custom_theme_pl_video_card', 28 );
add_action( 'woocommerce_after_single_product_summary', 'custom_theme_pl_video_card', 3 );
