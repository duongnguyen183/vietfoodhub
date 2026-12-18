<?php
/**
 * Generic final fallback for archive, blog index and other post types.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$posts_page = (int) get_option( 'page_for_posts' );
$heading    = is_home() ? ( $posts_page ? get_the_title( $posts_page ) : get_bloginfo( 'name' ) ) : ( is_archive() ? get_the_archive_title() : get_bloginfo( 'name' ) );
?>
<main class="inner-main" id="main-content">
	<div class="container">
		<header class="inner-hero">
			<h1><?php echo esc_html( $heading ); ?></h1>
		</header>
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<?php if ( 'vfh_dish' === get_post_type() ) : ?>
						<?php get_template_part( 'template-parts/dish-card' ); ?>
					<?php elseif ( 'vfh_recipe' === get_post_type() ) : ?>
						<?php get_template_part( 'template-parts/recipe-card' ); ?>
					<?php else : ?>
						<article <?php post_class( 'generic-entry generic-entry-card' ); ?> id="post-<?php the_ID(); ?>">
							<h2><a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( get_the_title() ); ?></a></h2>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
						</article>
					<?php endif; ?>
				<?php endwhile; ?>
			</div>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p class="empty-state"><?php echo esc_html( vfh_text( 'empty' ) ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
