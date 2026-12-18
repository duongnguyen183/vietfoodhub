<?php
/**
 * Standard WordPress page template.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main-content" class="inner-main">
	<div class="container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'generic-entry detail-layout' ); ?> id="post-<?php the_ID(); ?>">
				<header class="detail-heading">
					<h1><?php echo esc_html( get_the_title() ); ?></h1>
				</header>
				<div class="article-content">
					<?php
					the_content();
					wp_link_pages();
					?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php get_footer(); ?>
