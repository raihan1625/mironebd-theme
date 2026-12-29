<?php
/**
 * Site footer: feature strip, payment strip, widgets, bottom bar.
 *
 * @package MirOne_BD
 */

$phone_1 = get_theme_mod( 'mironebd_phone_1', '' );
$phone_2 = get_theme_mod( 'mironebd_phone_2', '' );
$address = get_theme_mod( 'mironebd_address', '' );
$fb      = get_theme_mod( 'mironebd_facebook', '' );
$ig      = get_theme_mod( 'mironebd_instagram', '' );
$tt      = get_theme_mod( 'mironebd_tiktok', '' );
$yt      = get_theme_mod( 'mironebd_youtube', '' );
$payimg  = get_theme_mod( 'mironebd_payment_image' );
?>
</div><!-- #main -->

<footer class="site-footer">

	<!-- Feature strip -->
	<div class="footer-features">
		<div class="container footer-features-inner">
			<div class="feature-item">
				<span class="feature-icon"><?php echo mironebd_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div><strong><?php esc_html_e( 'Fast Delivery', 'custom-theme' ); ?></strong><span><?php esc_html_e( 'All over Bangladesh', 'custom-theme' ); ?></span></div>
			</div>
			<div class="feature-item">
				<span class="feature-icon"><?php echo mironebd_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div><strong><?php esc_html_e( '100% Authentic', 'custom-theme' ); ?></strong><span><?php esc_html_e( 'Quality guaranteed', 'custom-theme' ); ?></span></div>
			</div>
			<div class="feature-item">
				<span class="feature-icon"><?php echo mironebd_icon( 'support' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div><strong><?php esc_html_e( 'Customer Support', 'custom-theme' ); ?></strong><span><?php echo esc_html( $phone_1 ); ?></span></div>
			</div>
			<div class="feature-item">
				<span class="feature-icon"><?php echo mironebd_icon( 'wallet' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div><strong><?php esc_html_e( 'Secure Payment', 'custom-theme' ); ?></strong><span><?php esc_html_e( 'bKash / Nagad / Cards', 'custom-theme' ); ?></span></div>
			</div>
		</div>
	</div>

	<!-- Payment strip -->
	<?php if ( $payimg ) : ?>
		<div class="footer-payment">
			<div class="container">
				<img src="<?php echo esc_url( $payimg ); ?>" alt="<?php esc_attr_e( 'Payment methods', 'custom-theme' ); ?>" loading="lazy">
			</div>
		</div>
	<?php endif; ?>

	<!-- Widget columns -->
	<div class="footer-main">
		<div class="container footer-main-inner">

			<div class="footer-col footer-about">
				<?php if ( has_custom_logo() ) : ?>
					<div class="footer-logo"><?php the_custom_logo(); ?></div>
				<?php else : ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-logo-text footer-logo-text">
						<span class="logo-mir">Mir</span><span class="logo-one">One</span>
					</a>
				<?php endif; ?>
				<p class="footer-tagline"><?php esc_html_e( 'You Are Unique', 'custom-theme' ); ?></p>
				<ul class="footer-contact">
					<li>
						<?php echo mironebd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $address ); ?></span>
					</li>
					<li>
						<?php echo mironebd_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>
							<a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', $phone_1 ) ); ?>"><?php echo esc_html( $phone_1 ); ?></a>,
							<a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', $phone_2 ) ); ?>"><?php echo esc_html( $phone_2 ); ?></a>
						</span>
					</li>
				</ul>
				<div class="footer-social">
					<?php if ( $fb ) : ?>
						<a href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener" aria-label="Facebook"><?php echo mironebd_icon( 'facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( $ig ) : ?>
						<a href="<?php echo esc_url( $ig ); ?>" target="_blank" rel="noopener" aria-label="Instagram"><?php echo mironebd_icon( 'instagram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( $tt ) : ?>
						<a href="<?php echo esc_url( $tt ); ?>" target="_blank" rel="noopener" aria-label="TikTok"><?php echo mironebd_icon( 'tiktok' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( $yt ) : ?>
						<a href="<?php echo esc_url( $yt ); ?>" target="_blank" rel="noopener" aria-label="YouTube"><?php echo mironebd_icon( 'youtube' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				</div>
			</div>

			<div class="footer-col">
				<h4 class="footer-title"><?php esc_html_e( 'Quick Links', 'custom-theme' ); ?></h4>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer-1',
						'container'      => false,
						'menu_class'     => 'footer-menu',
						'depth'          => 1,
						'fallback_cb'    => 'mironebd_footer_fallback',
					)
				);
				?>
			</div>

			<div class="footer-col">
				<h4 class="footer-title"><?php esc_html_e( 'Customer Service', 'custom-theme' ); ?></h4>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer-2',
						'container'      => false,
						'menu_class'     => 'footer-menu',
						'depth'          => 1,
						'fallback_cb'    => 'mironebd_footer_service_fallback',
					)
				);
				?>
			</div>

			<div class="footer-col footer-cats">
				<h4 class="footer-title"><?php esc_html_e( 'Top Categories', 'custom-theme' ); ?></h4>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<ul class="footer-menu">
						<?php
						wp_list_categories(
							array(
								'taxonomy'   => 'product_cat',
								'title_li'   => '',
								'number'     => 8,
								'hide_empty' => true,
								'depth'      => 1,
							)
						);
						?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Bottom bar -->
	<div class="footer-bottom">
		<div class="container footer-bottom-inner">
			<p>
				&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>.
				<?php esc_html_e( 'All rights reserved.', 'custom-theme' ); ?>
			</p>
		</div>
	</div>
</footer>

</div><!-- #page -->
<?php wp_footer(); ?>
</body>
</html>
