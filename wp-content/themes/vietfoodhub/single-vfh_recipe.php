<?php
/**
 * Recipe detail template with ingredient and cooking controls.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	$recipe_id     = get_the_ID();
	$dish_id       = vfh_dish_id( $recipe_id );
	$archive       = get_post_type_archive_link( 'vfh_recipe' );
	$archive       = $archive ? $archive : home_url( '/' );
	$prep          = absint( vfh_field( 'vfh_prep', $recipe_id ) );
	$cook          = absint( vfh_field( 'vfh_cook', $recipe_id ) );
	$servings      = absint( vfh_field( 'vfh_servings', $recipe_id ) );
	$ingredients   = vfh_recipe_ingredient_records( $recipe_id );
	$steps         = function_exists( 'vfhc_read_api_recipe_step_texts' )
		? vfhc_read_api_recipe_step_texts( $recipe_id )
		: vfh_recipe_lines( $recipe_id, 'vfh_steps', 'vfh_step_instruction' );
	$can_scale     = vfh_recipe_can_scale( $ingredients, $servings );
	$tips          = trim( (string) vfh_field( 'vfh_cooking_tips', $recipe_id ) );
	$swaps         = trim( (string) vfh_field( 'vfh_ingredient_substitutes', $recipe_id ) );
	$intro         = trim( wp_strip_all_tags( get_the_excerpt() ) );
	$extra         = vfh_recipe_unique_editorial_content( $recipe_id, $intro );
	$hero_image    = vfh_recipe_main_visual_image( $recipe_id, 'vfh-recipe__hero-photo', '(max-width:760px) min(94vw, 440px), (max-width:1296px) 50vw, 600px' );
	$title_parts   = vfh_detail_title_parts( get_the_title() );
	$dish_url      = $dish_id ? get_permalink( $dish_id ) : '';
	$dish_resolved = $dish_id ? vfh_media_resolve( $dish_id ) : array( 'id' => 0 );
	$dish_intro    = $dish_id ? trim( wp_strip_all_tags( get_the_excerpt( $dish_id ) ) ) : '';
	?>
<main
	id="main-content"
	class="vfh-recipe"
	data-recipe-id="<?php echo esc_attr( (string) $recipe_id ); ?>"
	data-language="<?php echo esc_attr( vfh_lang() ); ?>"
	data-prev="<?php echo esc_attr( vfh_recipe_ui( 'previous' ) ); ?>"
	data-next="<?php echo esc_attr( vfh_recipe_ui( 'next' ) ); ?>"
	data-finish="<?php echo esc_attr( vfh_recipe_ui( 'exit_cooking' ) ); ?>"
	data-step="<?php echo esc_attr( vfh_recipe_ui( 'step' ) ); ?>"
	data-of="<?php echo esc_attr( vfh_recipe_ui( 'of' ) ); ?>">
	<article>
	<header class="vfh-recipe__hero">
		<div class="vfh-recipe__shell vfh-recipe__hero-grid">
		<div class="vfh-recipe__hero-copy">
			<p class="vfh-recipe__eyebrow"><?php echo esc_html( vfh_recipe_ui( 'eyebrow' ) ); ?></p>
			<a class="vfh-recipe__back" href="<?php echo esc_url( $archive ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( vfh_recipe_ui( 'back_to_recipes' ) ); ?></a>
			<h1 class="vfh-detail-title"><span class="vfh-detail-title__primary"><?php echo esc_html( $title_parts[0] ); ?></span>
			<?php
			if ( $title_parts[1] ) :
				?>
				<span class="vfh-detail-title__subtitle"><?php echo esc_html( $title_parts[1] ); ?></span><?php endif; ?></h1>
			<?php
			if ( '' !== $intro ) :
				?>
				<p class="vfh-recipe__intro"><?php echo esc_html( $intro ); ?></p><?php endif; ?>
			<?php if ( $prep || $cook || $servings ) : ?>
			<dl class="vfh-recipe__meta">
				<?php
				if ( $prep ) :
					?>
					<div class="vfh-detail-fact--prep"><dt><?php echo esc_html( vfh_recipe_ui( 'prep' ) ); ?></dt><dd><?php echo esc_html( vfh_recipe_duration( $prep ) ); ?></dd></div><?php endif; ?>
				<?php
				if ( $cook ) :
					?>
					<div class="vfh-detail-fact--cook"><dt><?php echo esc_html( vfh_recipe_ui( 'cook' ) ); ?></dt><dd><?php echo esc_html( vfh_recipe_duration( $cook ) ); ?></dd></div><?php endif; ?>
				<?php
				if ( $prep && $cook ) :
					?>
					<div class="vfh-detail-fact--total"><dt><?php echo esc_html( vfh_recipe_ui( 'total' ) ); ?></dt><dd><?php echo esc_html( vfh_recipe_duration( $prep + $cook ) ); ?></dd></div><?php endif; ?>
				<?php
				if ( $servings ) :
					?>
					<div class="vfh-detail-fact--servings"><dt><?php echo esc_html( vfh_recipe_ui( 'servings' ) ); ?></dt><dd data-recipe-serving-output><?php echo esc_html( (string) $servings ); ?></dd></div><?php endif; ?>
			</dl>
			<?php endif; ?>
			<div class="vfh-recipe__actions">
			<?php
			if ( $steps ) :
				?>
				<button type="button" class="vfh-recipe__button vfh-recipe__button--ivory" data-open-cooking hidden><?php echo esc_html( vfh_recipe_ui( 'start_cooking' ) ); ?></button><?php endif; ?>
			<?php
			if ( $ingredients ) :
				?>
				<a class="vfh-recipe__button vfh-recipe__button--outline" href="#recipe-ingredients"><?php echo esc_html( vfh_recipe_ui( 'view_ingredients' ) ); ?> <span aria-hidden="true">↓</span></a><?php endif; ?>
			</div>
		</div>
		<div class="vfh-recipe__hero-visual<?php echo 'photo' === $hero_image['type'] ? ' has-editorial-photo' : ''; ?>">
			<?php echo $hero_image['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped Media Resolver HTML. ?>
		</div>
		</div>
	</header>
	<?php if ( '' !== trim( wp_strip_all_tags( $extra ) ) ) : ?>
		<div class="vfh-recipe__shell vfh-recipe__editor-content"><?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress the_content filter output. ?></div>
	<?php endif; ?>
	<div class="vfh-recipe__shell vfh-recipe__body" id="recipe-method">
		<p class="vfh-recipe__section-kicker"><?php echo esc_html( vfh_recipe_ui( 'intro_heading' ) ); ?></p>
		<div class="vfh-recipe__columns">
		<section class="vfh-recipe__ingredients" id="recipe-ingredients" aria-labelledby="vfh-ingredients-title">
			<div class="vfh-recipe__panel-heading">
			<h2 id="vfh-ingredients-title"><?php echo esc_html( vfh_recipe_ui( 'ingredients' ) ); ?></h2>
			<?php if ( $can_scale ) : ?>
			<div class="vfh-recipe__portion-wrap">
				<span class="vfh-recipe__portion-label" id="vfh-portion-label"><?php echo esc_html( vfh_recipe_ui( 'servings' ) ); ?></span>
				<div
					class="vfh-recipe__portion"
					data-recipe-portion
					hidden
					data-base-serving="<?php echo esc_attr( (string) $servings ); ?>"
					role="group"
					aria-labelledby="vfh-portion-label">
				<button type="button" data-portion-minus aria-label="<?php echo esc_attr( vfh_recipe_ui( 'decrease_servings' ) ); ?>">−</button><output data-portion-value aria-live="polite"><?php echo esc_html( (string) $servings ); ?></output><button type="button" data-portion-plus aria-label="<?php echo esc_attr( vfh_recipe_ui( 'increase_servings' ) ); ?>">+</button>
				</div>
			</div>
			<?php endif; ?>
			</div>
			<?php if ( $ingredients ) : ?>
			<ul class="vfh-recipe__ingredient-list" data-recipe-ingredients>
				<?php
				foreach ( $ingredients as $ingredient ) :
					$amount = ! empty( $ingredient['structured'] ) ? rtrim( rtrim( number_format( (float) $ingredient['quantity'], 4, '.', '' ), '0' ), '.' ) : '';
					if ( ! empty( $ingredient['structured'] ) && '' === $amount ) {
						$amount = '0';
					}
					$name = ! empty( $ingredient['structured'] ) ? $ingredient['name'] : $ingredient['legacy'];
					$note = ! empty( $ingredient['structured'] ) ? (string) ( $ingredient['note'] ?? '' ) : '';
					$unit = ! empty( $ingredient['structured'] ) ? (string) $ingredient['unit'] : '';
					$text = ! empty( $ingredient['structured'] ) ? trim( $amount . ' ' . $unit . ' · ' . $name ) . ( '' !== $note ? ' (' . $note . ')' : '' ) : $name;
					?>
				<li><label><input type="checkbox" data-ingredient-check><span 
					<?php
					if ( $can_scale ) :
						?>
	data-ingredient-label data-quantity="<?php echo esc_attr( $amount ); ?>" data-unit="<?php echo esc_attr( $unit ); ?>" data-name="<?php echo esc_attr( $name ); ?>" data-note="<?php echo esc_attr( $note ); ?>" data-scalable="<?php echo ! empty( $ingredient['scalable'] ) ? '1' : '0'; ?>"<?php endif; ?>><?php echo esc_html( $text ); ?></span></label></li>
			<?php endforeach; ?>
			</ul>
			<p class="vfh-recipe__progress" role="status" aria-live="polite"><span data-ingredient-progress>0 / <?php echo esc_html( (string) count( $ingredients ) ); ?></span> <?php echo esc_html( vfh_recipe_ui( 'prepared' ) ); ?></p>
			<progress class="vfh-recipe__ingredient-track" data-ingredient-track max="<?php echo esc_attr( (string) count( $ingredients ) ); ?>" value="0" aria-hidden="true" hidden></progress>
				<?php
			else :
				?>
				<p class="vfh-recipe__empty"><?php echo esc_html( vfh_recipe_ui( 'missing_ingredients' ) ); ?></p><?php endif; ?>
			<?php
			if ( $ingredients && ! $can_scale && $servings ) :
				?>
				<p class="vfh-recipe__hint"><?php echo esc_html( vfh_recipe_ui( 'legacy_hint' ) ); ?></p><?php endif; ?>
		</section>
		<section class="vfh-recipe__steps" aria-labelledby="vfh-steps-title">
			<div class="vfh-recipe__panel-heading"><h2 id="vfh-steps-title"><?php echo esc_html( vfh_recipe_ui( 'method' ) ); ?></h2></div>
			<?php
			if ( $steps ) :
				?>
				<ol class="vfh-recipe__step-list" data-recipe-steps>
				<?php
				foreach ( $steps as $index => $step ) :
					?>
				<li><span class="vfh-recipe__step-number" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span><p><?php echo nl2br( esc_html( $step ) ); ?></p></li><?php endforeach; ?></ol>
				<?php
			else :
				?>
				<p class="vfh-recipe__empty"><?php echo esc_html( vfh_recipe_ui( 'missing_steps' ) ); ?></p><?php endif; ?>
		</section>
		</div>
	</div>
	<?php if ( '' !== $tips || '' !== $swaps ) : ?>
	<div class="vfh-recipe__shell vfh-recipe__notes">
		<?php
		if ( '' !== $tips ) :
			?>
			<aside><small><?php echo esc_html( vfh_recipe_ui( 'notes' ) ); ?></small><p><?php echo nl2br( esc_html( $tips ) ); ?></p></aside><?php endif; ?>
		<?php
		if ( '' !== $swaps ) :
			?>
			<aside><small><?php echo esc_html( vfh_recipe_ui( 'substitutions' ) ); ?></small><p><?php echo nl2br( esc_html( $swaps ) ); ?></p></aside><?php endif; ?>
	</div>
	<?php endif; ?>
	<?php if ( $dish_id && $dish_url ) : ?>
	<section class="vfh-recipe__ending" aria-labelledby="vfh-story-title"><div class="vfh-recipe__shell">
		<a href="<?php echo esc_url( $dish_url ); ?>" class="vfh-recipe__story-card">
		<?php
		if ( ! empty( $dish_resolved['id'] ) ) :
			?>
			<span class="vfh-recipe__story-image"><?php echo vfh_dish_image_html( $dish_id, 'vfh-recipe__story-photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped image markup. ?></span><?php endif; ?>
		<span class="vfh-recipe__story-copy"><span class="vfh-recipe__story-kicker"><?php echo esc_html( vfh_recipe_ui( 'the_story' ) ); ?></span><span id="vfh-story-title" class="vfh-recipe__story-title"><?php echo esc_html( get_the_title( $dish_id ) ); ?></span>
		<?php
		if ( $dish_intro ) :
			?>
			<span class="vfh-recipe__story-excerpt"><?php echo esc_html( wp_trim_words( $dish_intro, 25 ) ); ?></span><?php endif; ?><span class="vfh-recipe__story-action"><?php echo esc_html( vfh_recipe_ui( 'back_to_dish' ) ); ?></span></span>
		</a>
	</div></section>
	<?php endif; ?>
	</article>
	<?php if ( $steps ) : ?>
	<dialog class="vfh-recipe__dialog" data-recipe-dialog aria-labelledby="vfh-cook-title" aria-describedby="vfh-cook-text">
	<div class="vfh-recipe__dialog-inner">
		<div class="vfh-recipe__dialog-head"><div><small><?php echo esc_html( vfh_recipe_ui( 'cooking_mode' ) ); ?></small><h2 id="vfh-cook-title"><?php echo esc_html( get_the_title() ); ?></h2></div><button type="button" data-close-cooking aria-label="<?php echo esc_attr( vfh_recipe_ui( 'close' ) ); ?>">×</button></div>
		<div class="vfh-recipe__cook-track" aria-hidden="true"><span data-cook-progress-bar></span></div>
		<div class="vfh-recipe__dialog-content"><p data-cook-index role="status" aria-live="polite"></p><p data-cook-text id="vfh-cook-text"></p></div>
		<div class="vfh-recipe__dialog-actions"><button type="button" data-cook-previous><?php echo esc_html( vfh_recipe_ui( 'previous' ) ); ?></button><button type="button" data-cook-next><?php echo esc_html( vfh_recipe_ui( 'next' ) ); ?></button></div>
	</div>
	</dialog>
	<?php endif; ?>
</main>
	<?php
endwhile;
get_footer();
