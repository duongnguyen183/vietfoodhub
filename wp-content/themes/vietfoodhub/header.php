<?php
/**
 * Header for VietFoodHub.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main-content"><?php echo esc_html( vfh_text( 'skip' ) ); ?></a>
<div class="site-wrap" id="page-top">
<header class="site-header" data-header>
	<div class="nav-shell container">
	<a
		class="brand brand--logo"
		href="<?php echo esc_url( function_exists( 'pll_home_url' ) ? pll_home_url( vfh_lang() ) : home_url( '/' ) ); ?>"
		aria-label="VietFoodHub — <?php echo esc_attr( vfh_text( 'home' ) ); ?>">
		<img
			class="brand-logo"
			src="<?php echo esc_url( get_theme_file_uri( 'assets/images/brand/logo-wordmark-ivory.svg' ) ); ?>"
			width="584"
			height="108"
			alt="VietFoodHub"
			decoding="async"
			fetchpriority="high">
	</a>
	<button class="mobile-menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" data-menu-toggle>
		<span class="screen-reader-text"><?php echo esc_html( vfh_text( 'menu' ) ); ?></span><span></span><span></span><span></span>
	</button>
	<nav class="main-nav" id="main-nav" aria-label="<?php echo esc_attr( vfh_text( 'primary_navigation' ) ); ?>">
		<a <?php echo is_front_page() ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url( function_exists( 'pll_home_url' ) ? pll_home_url( vfh_lang() ) : home_url( '/' ) ); ?>"><?php echo esc_html( vfh_text( 'home' ) ); ?></a>
		<a <?php echo is_singular( 'vfh_dish' ) ? 'class="is-section-current"' : ( is_post_type_archive( 'vfh_dish' ) ? 'aria-current="page"' : '' ); ?> href="<?php echo esc_url( ( get_post_type_archive_link( 'vfh_dish' ) ? get_post_type_archive_link( 'vfh_dish' ) : home_url( '/' ) ) ); ?>"><?php echo esc_html( vfh_text( 'dishes' ) ); ?></a>
		<a <?php echo is_singular( 'vfh_recipe' ) ? 'class="is-section-current"' : ( is_post_type_archive( 'vfh_recipe' ) ? 'aria-current="page"' : '' ); ?> href="<?php echo esc_url( ( get_post_type_archive_link( 'vfh_recipe' ) ? get_post_type_archive_link( 'vfh_recipe' ) : home_url( '/' ) ) ); ?>"><?php echo esc_html( vfh_text( 'recipes' ) ); ?></a>
		<?php vfh_languages(); ?>
	</nav>
	</div>
</header>
