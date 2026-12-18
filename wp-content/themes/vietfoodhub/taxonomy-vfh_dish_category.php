<?php
/**
 * Taxonomy Vfh Dish Category for VietFoodHub.
 *
 * @package VietFoodHub
 */

get_header();
?>
<main class="inner-main" id="main-content">
	<div class="container">
		<header class="inner-hero">
			<span class="kicker kicker-line"><?php echo esc_html( vfh_text( 'categories_kicker' ) ); ?></span>
			<h1><?php single_term_title(); ?></h1>
			<?php the_archive_description( '<p>', '</p>' ); ?>
		</header>
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/dish-card' );
				endwhile;
				?>
			</div>
			<nav class="pagination" aria-label="<?php echo esc_attr( vfh_text( 'pagination' ) ); ?>"><?php the_posts_pagination(); ?></nav>
		<?php else : ?>
			<p class="empty-state"><?php echo esc_html( vfh_text( 'empty' ) ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
