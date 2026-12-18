<?php
/**
 * Recipe Card for VietFoodHub.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$card_post = isset( $args['post'] ) && $args['post'] instanceof WP_Post ? $args['post'] : get_post();
if ( ! $card_post ) {
	return;
}
$mins     = (int) vfh_field( 'vfh_prep', $card_post->ID ) + (int) vfh_field( 'vfh_cook', $card_post->ID );
$servings = (int) vfh_field( 'vfh_servings', $card_post->ID );
?>
<article class="recipe-card" data-reveal>
	<a class="card-link" href="<?php echo esc_url( get_permalink( $card_post ) ); ?>">
		<div class="recipe-card__image"><?php echo vfh_image( $card_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $mins ) : ?>
				<span class="time-pill"><?php echo esc_html( $mins . ' ' . vfh_text( 'min' ) ); ?></span>
			<?php endif; ?>
		</div>
		<div class="recipe-card__body">
			<h3><?php echo esc_html( get_the_title( $card_post ) ); ?></h3>
			<p><?php echo esc_html( get_the_excerpt( $card_post ) ); ?></p>
			<div class="recipe-card__meta">
				<?php if ( $servings ) : ?>
					<span><?php echo esc_html( $servings . ' ' . vfh_text( 'servings' ) ); ?></span><?php endif; ?><span class="inline-action"><?php echo esc_html( vfh_text( 'recipe_detail' ) ); ?></span>
			</div>
		</div>
	</a>
</article>
