<?php
/**
 * Site header: top bar, main header (logo/search/icons), nav bar.
 *
 * @package MirOne_BD
 */

$phone_1    = get_theme_mod( 'mironebd_phone_1', '' );
$phone_2    = get_theme_mod( 'mironebd_phone_2', '' );
$topbar_txt = get_theme_mod( 'mironebd_topbar_text', __( 'FREE SHIPPING FOR ALL ORDERS OF 5000TK', 'custom-theme' ) );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'custom-theme' ); ?></a>

<header class="site-header" id="siteHeader">

	<!-- Top bar -->
	<div class="topbar">
		<div class="container topbar-inner">
			<div class="topbar-left">
				<span class="topbar-notice"><?php echo esc_html( $topbar_txt ); ?></span>
			</div>
			<div class="topbar-right">
				<?php if ( has_nav_menu( 'topbar' ) ) : ?>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'topbar',
							'container'      => false,
							'menu_class'     => 'topbar-menu',
							'depth'          => 1,
							'fallback_cb'    => false,
						)
					);
					?>
				<?php else : ?>
					<a href="<?php echo esc_url( home_url( '/compare/' ) ); ?>" class="topbar-link"><?php esc_html_e( 'Compare', 'custom-theme' ); ?></a>
					<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
						<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="topbar-link"><?php esc_html_e( 'Login / Register', 'custom-theme' ); ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Main header -->
	<div class="header-main">
		<div class="container header-main-inner">

			<button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="<?php esc_attr_e( 'Menu', 'custom-theme' ); ?>" aria-expanded="false">
				<?php echo mironebd_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<div class="site-branding">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-logo-text">
						<span class="logo-mir">Mir</span><span class="logo-one">One</span>
						<em><?php esc_html_e( 'You Are Unique', 'custom-theme' ); ?></em>
					</a>
				<?php endif; ?>
			</div>

			<div class="header-search">
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<form role="search" method="get" class="header-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<?php mironebd_category_select(); ?>
						<input type="search" class="search-field" placeholder="<?php esc_attr_e( 'Search for products', 'custom-theme' ); ?>" value="<?php echo get_search_query(); ?>" name="s">
						<input type="hidden" name="post_type" value="product">
						<button type="submit" class="search-submit" aria-label="<?php esc_attr_e( 'Search', 'custom-theme' ); ?>">
							<?php echo mironebd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					</form>
				<?php else : ?>
					<?php get_search_form(); ?>
				<?php endif; ?>
			</div>

			<div class="header-icons">
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="header-icon-link" title="<?php esc_attr_e( 'My Account', 'custom-theme' ); ?>">
						<?php echo mironebd_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="header-icon-label"><?php esc_html_e( 'Account', 'custom-theme' ); ?></span>
					</a>
					<a href="<?php echo esc_url( home_url( '/compare/' ) ); ?>" class="header-icon-link header-compare" title="<?php esc_attr_e( 'Compare', 'custom-theme' ); ?>">
						<?php echo mironebd_icon( 'compare' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="header-icon-label"><?php esc_html_e( 'Compare', 'custom-theme' ); ?></span>
					</a>
					<?php mironebd_cart_link(); ?>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Nav bar -->
	<nav class="header-nav" id="headerNav">
		<div class="container header-nav-inner">

			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<div class="browse-categories" id="browseCats">
					<button class="browse-btn" aria-expanded="false">
						<?php echo mironebd_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'BROWSE CATEGORIES', 'custom-theme' ); ?></span>
						<?php echo mironebd_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<div class="browse-dropdown">
						<?php
						wp_list_categories(
							array(
								'taxonomy'     => 'product_cat',
								'title_li'     => '',
								'hierarchical' => true,
								'depth'        => 2,
								'hide_empty'   => true,
							)
						);
						?>
					</div>
				</div>
			<?php endif; ?>

			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'main-menu',
					'container'      => false,
					'menu_class'     => 'main-menu',
					'depth'          => 2,
					'fallback_cb'    => 'mironebd_main_menu_fallback',
				)
			);
			?>

			<div class="header-nav-phone">
				<?php echo mironebd_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div class="nav-phone-text">
					<small><?php esc_html_e( 'Call us now', 'custom-theme' ); ?></small>
					<a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', $phone_1 ) ); ?>"><?php echo esc_html( $phone_1 ); ?></a>
				</div>
			</div>
		</div>
	</nav>
</header>

<!-- Mobile drawer -->
<div class="mobile-drawer" id="mobileDrawer" aria-hidden="true" inert>
	<div class="mobile-drawer-head">
		<span><?php esc_html_e( 'Menu', 'custom-theme' ); ?></span>
		<button class="mobile-drawer-close" id="mobileDrawerClose" aria-label="<?php esc_attr_e( 'Close', 'custom-theme' ); ?>">
			<?php echo mironebd_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
	</div>
	<div class="mobile-drawer-body">
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<div class="mobile-drawer-search">
				<form role="search" method="get" class="header-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="search" class="search-field" placeholder="<?php esc_attr_e( 'Search products...', 'custom-theme' ); ?>" name="s">
					<input type="hidden" name="post_type" value="product">
				</form>
			</div>
			<h4 class="mobile-drawer-title"><?php esc_html_e( 'Categories', 'custom-theme' ); ?></h4>
			<ul class="mobile-cat-list">
				<?php
				wp_list_categories(
					array(
						'taxonomy'     => 'product_cat',
						'title_li'     => '',
						'hierarchical' => true,
						'depth'        => 2,
						'hide_empty'   => true,
					)
				);
				?>
			</ul>
		<?php endif; ?>
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'mobile',
				'container'      => false,
				'menu_class'     => 'mobile-menu',
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);
		?>
	</div>
</div>
<div class="drawer-overlay" id="drawerOverlay"></div>

<?php
$mironebd_mt_hide  = function_exists( 'is_product' ) && is_product() && get_theme_mod( 'mironebd_mt_hide_product', true );
$mironebd_mt_fb    = trim( (string) get_theme_mod( 'mironebd_facebook', '' ) );
?>
<?php if ( class_exists( 'WooCommerce' ) && ! $mironebd_mt_hide ) : ?>
	<!-- Mobile sticky bottom toolbar -->
	<div class="mobile-toolbar">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mt-item">
			<?php echo mironebd_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'Home', 'custom-theme' ); ?></span>
		</a>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="mt-item">
			<?php echo mironebd_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'Shop', 'custom-theme' ); ?></span>
		</a>
		<?php if ( '' !== $mironebd_mt_fb ) : ?>
			<a href="<?php echo esc_url( $mironebd_mt_fb ); ?>" class="mt-item" target="_blank" rel="noopener">
				<?php echo mironebd_icon( 'facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'Facebook', 'custom-theme' ); ?></span>
			</a>
		<?php endif; ?>
		<?php mironebd_mt_cart_link(); ?>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="mt-item">
			<?php echo mironebd_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'Account', 'custom-theme' ); ?></span>
		</a>
	</div>
<?php endif; ?>

<div id="page" class="site">
<div id="main" class="site-content">
