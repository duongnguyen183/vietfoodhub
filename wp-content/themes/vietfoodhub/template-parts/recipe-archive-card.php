<?php
/**
 * Photo-first editorial Recipe card. Visible card content supplies the link name.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$recipe_card_id               = get_the_ID();
$minutes                      = absint( vfh_field( 'vfh_prep', $recipe_card_id ) ) + absint( vfh_field( 'vfh_cook', $recipe_card_id ) );
$servings                     = absint( vfh_field( 'vfh_servings', $recipe_card_id ) );
$card_image                   = vfh_recipe_archive_image( $recipe_card_id, 'vfh-recipes-item__img', false, '(max-width:699px) 34vw, (max-width:1159px) 45vw, 380px' );
$region                       = vfh_recipe_archive_region( $recipe_card_id );
list( $card_main, $card_sub ) = vfh_collection_recipe_names( $recipe_card_id );
?>
<article class="vfh-recipes-item">
	<a class="vfh-recipes-item__link" href="<?php the_permalink(); ?>">
		<div class="vfh-recipes-item__media vfh-recipes-media--<?php echo esc_attr( $card_image['type'] ); ?>" aria-hidden="true">
			<?php echo $card_image['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme image helper escapes attributes. ?>
		</div>
		<div class="vfh-recipes-item__content">
			<?php if ( $region ) : ?>
				<span class="vfh-recipes-item__region"><?php echo esc_html( vfh_text( 'recipe_archive_' . $region ) ); ?></span>
			<?php endif; ?>
			<h3><?php echo esc_html( $card_main ); ?></h3>
			<?php // Keep the editorial subtitle separate from the primary title; both contribute to the link name. ?>
			<?php if ( $card_sub ) : ?>
				<span class="vfh-recipes-item__subtitle"><?php echo esc_html( $card_sub ); ?></span>
			<?php endif; ?>
			<div class="vfh-recipes-item__bottom">
				<?php if ( $minutes || $servings ) : ?>
					<div class="vfh-recipes-item__meta">
						<?php if ( $minutes ) : ?>
							<span class="vfh-recipes-item__time"><span class="screen-reader-text"><?php echo esc_html( vfh_text( 'recipe_archive_time' ) . ': ' ); ?></span><?php echo esc_html( vfh_collection_duration( $minutes ) ); ?></span>
						<?php endif; ?>
						<?php if ( $servings ) : ?>
							<span class="vfh-recipes-item__servings"><?php echo esc_html( $servings . ' ' . vfh_text( 'servings' ) ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<span class="vfh-recipes-item__action"><?php echo esc_html( vfh_text( 'recipe_archive_view' ) ); ?> </span>
			</div>
		</div>
	</a>
</article>
