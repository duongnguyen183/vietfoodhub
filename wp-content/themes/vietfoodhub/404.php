<?php
/**
 * 404 for VietFoodHub.
 *
 * @package VietFoodHub
 */

get_header();
?>
<main id="main-content" class="inner-main">
	<div class="container not-found">
		<span class="big-404">404</span>
		<h1><?php echo esc_html( vfh_text( 'not_found' ) ); ?></h1>
		<a class="button button-main" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( vfh_text( 'return_home' ) ); ?></a>
	</div>
</main>
<?php get_footer(); ?>
