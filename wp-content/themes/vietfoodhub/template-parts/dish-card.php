<?php
/**
 * Dish Card for VietFoodHub.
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
$region_terms = get_the_terms( $card_post->ID, 'vfh_region' );
?>
<article class="dish-card" data-reveal>
	<a class="card-link" href="<?php echo esc_url( get_permalink( $card_post ) ); ?>" aria-label="<?php echo esc_attr( get_the_title( $card_post ) ); ?>">
		<div class="dish-card__image"><?php echo vfh_image( $card_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Controlled helper. ?></div>
		<div class="dish-card__body">
			<?php if ( $region_terms && ! is_wp_error( $region_terms ) ) : ?>
				<span class="kicker small-kicker"><?php echo esc_html( $region_terms[0]->name ); ?></span>
			<?php endif; ?>
			<h3><?php echo esc_html( get_the_title( $card_post ) ); ?></h3>
			<p><?php echo esc_html( get_the_excerpt( $card_post ) ); ?></p>
		</div>
	</a>
</article>
