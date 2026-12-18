<?php
/**
 * Site footer — useful destinations and a simple copyright line.
 * The Atlas homepage keeps its compact footer to preserve the one-screen experience.
 * Language selection lives in the header; never duplicate it here.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$footer_language = vfh_lang();
$footer_home     = function_exists( 'pll_home_url' ) ? pll_home_url( $footer_language ) : home_url( '/' );
$footer_dishes   = get_post_type_archive_link( 'vfh_dish' );
$footer_dishes   = $footer_dishes ? $footer_dishes : $footer_home;
$footer_recipes  = get_post_type_archive_link( 'vfh_recipe' );
$footer_recipes  = $footer_recipes ? $footer_recipes : $footer_home;
$footer_year     = date_i18n( 'Y' );
?>
<?php if ( is_front_page() ) : ?>
<footer class="atlas-minimal-footer vfh-footer-home" id="footer">
	<div class="container vfh-footer-home__inner">
	<div class="vfh-footer-home__brand">
		<a href="<?php echo esc_url( $footer_home ); ?>" aria-label="VietFoodHub — <?php echo esc_attr( vfh_text( 'home' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/brand/logo-wordmark-ivory.svg' ) ); ?>" width="584" height="108" alt="" loading="lazy" decoding="async"></a>
		<p><?php echo esc_html( vfh_text( 'footer_text' ) ); ?></p>
	</div>
	<nav aria-label="<?php echo esc_attr( vfh_text( 'explore' ) ); ?>">
		<a href="<?php echo esc_url( $footer_home ); ?>"><?php echo esc_html( vfh_text( 'home' ) ); ?></a>
		<a href="<?php echo esc_url( $footer_dishes ); ?>"><?php echo esc_html( vfh_text( 'dishes' ) ); ?></a>
		<a href="<?php echo esc_url( $footer_recipes ); ?>"><?php echo esc_html( vfh_text( 'recipes' ) ); ?></a>
	</nav>
	<div class="vfh-footer-home__bottom">
		<small>© <?php echo esc_html( $footer_year ); ?> VietFoodHub</small>
		<a href="#page-top"><?php echo esc_html( 'vi' === $footer_language ? 'Về đầu trang' : 'Back to top' ); ?> <span aria-hidden="true">↑</span></a>
	</div>
	</div>
</footer>
<?php else : ?>
<footer class="site-footer vfh-footer" id="footer">
	<div class="container">
	<div class="vfh-footer__main">
		<div class="vfh-footer__brand">
		<a
			class="brand brand--logo brand--logo-footer"
			href="<?php echo esc_url( $footer_home ); ?>"
			aria-label="VietFoodHub — <?php echo esc_attr( vfh_text( 'home' ) ); ?>">
			<img
				class="brand-logo"
				src="<?php echo esc_url( get_theme_file_uri( 'assets/images/brand/logo-wordmark.svg' ) ); ?>"
				width="584"
				height="108"
				alt=""
				loading="lazy"
				decoding="async">
		</a>
		<p><?php echo esc_html( vfh_text( 'footer_text' ) ); ?></p>
		</div>
		<nav class="vfh-footer__links" aria-label="<?php echo esc_attr( vfh_text( 'explore' ) ); ?>">
		<a href="<?php echo esc_url( $footer_home ); ?>"><?php echo esc_html( vfh_text( 'home' ) ); ?></a>
		<a href="<?php echo esc_url( $footer_dishes ); ?>"><?php echo esc_html( vfh_text( 'all_dishes' ) ); ?></a>
		<a href="<?php echo esc_url( $footer_recipes ); ?>"><?php echo esc_html( vfh_text( 'all_recipes' ) ); ?></a>
		</nav>
	</div>
	<div class="vfh-footer__bottom">
		<small>© <?php echo esc_html( $footer_year ); ?> VietFoodHub</small>
		<a href="#page-top"><?php echo esc_html( 'vi' === $footer_language ? 'Về đầu trang' : 'Back to top' ); ?> <span aria-hidden="true">↑</span></a>
	</div>
	</div>
</footer>
<?php endif; ?>
</div>
<?php wp_footer(); ?>
</body></html>
