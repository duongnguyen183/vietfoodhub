<?php
/**
 * Search for VietFoodHub.
 *
 * @package VietFoodHub
 */

get_header();
?>
<main id="main-content" class="inner-main">
	<div class="container">
		<header class="inner-hero">
			<span class="kicker kicker-line"><?php echo esc_html( vfh_text( 'search' ) ); ?></span>
			<h1><?php echo esc_html( get_search_query() ); ?></h1>
			<?php vfh_search_box( 'results-search' ); ?>
		</header>
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					if ( 'vfh_recipe' === get_post_type() ) {
						get_template_part( 'template-parts/recipe-card' );
					} else {
						get_template_part( 'template-parts/dish-card' );
					}
				endwhile;
				?>
			</div>
			<nav class="pagination" aria-label="<?php echo esc_attr( vfh_text( 'pagination' ) ); ?>"><?php the_posts_pagination(); ?></nav>
		<?php else : ?>
			<p class="empty-state"><?php echo esc_html( vfh_text( 'no_results' ) ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
