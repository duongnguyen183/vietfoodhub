<?php
/**
 * Dish detail template using the current Dish as its content source.
 *
 * @package VietFoodHub
 */

get_header();
?>
<main id="main-content" class="vfh-dish">
<?php
while ( have_posts() ) :
	the_post();
	$dish_detail_id          = get_the_ID();
	$name                    = vfh_dish_local_name( $dish_detail_id );
	$is_pho                  = vfh_dish_is_pho( $dish_detail_id );
	$excerpt                 = trim( wp_strip_all_tags( get_the_excerpt() ) );
	$content                 = trim( (string) get_post_field( 'post_content', $dish_detail_id ) );
	$has_story               = (bool) $content;
	$story_html              = $has_story ? apply_filters( 'the_content', $content ) : '';
	$ingredients             = vfh_dish_ingredient_entries( $dish_detail_id );
	$ingredients_have_images = (bool) array_filter( array_column( $ingredients, 'image_id' ) );
	$recipes                 = vfh_dish_published_recipes( $dish_detail_id );
	$related                 = vfh_dish_related_posts( $dish_detail_id );
	$region_terms            = get_the_terms( $dish_detail_id, 'vfh_region' );
	$region_name             = is_array( $region_terms ) && $region_terms ? $region_terms[0]->name : vfh_dish_copy( 'region' );
	$region_label            = is_array( $region_terms ) && $region_terms ? $region_terms[0]->name : '';
	$breadcrumb_region       = vfh_dish_breadcrumb_region( $dish_detail_id, $region_terms );
	$geo_place               = vfh_dish_atlas_place( $dish_detail_id );
	$source_url              = vfh_field( 'vfh_story_source_url', $dish_detail_id );
	$source_url              = is_string( $source_url ) && preg_match( '/^https:\/\//i', $source_url ) ? $source_url : '';
	$atlas_url               = function_exists( 'pll_home_url' ) ? pll_home_url( vfh_lang() ) : home_url( '/' );
	$primary_recipe          = $recipes ? $recipes[0] : null;
	$dish_title_parts        = vfh_detail_title_parts( get_the_title( $dish_detail_id ) );
	$dish_visual             = vfh_media_resolve( $dish_detail_id );
	$dish_has_photo          = ! empty( $dish_visual['id'] ) && 'photo' === vfh_media_presentation_type( $dish_visual['id'], $dish_visual['origin'] );
	$recipe_visual           = $primary_recipe ? vfh_recipe_archive_image( $primary_recipe->ID, 'recipe-photo', false, '(max-width:760px) 90vw, (max-width:1200px) 44vw, 540px' ) : null;
	$recipe_has_visual       = $recipe_visual && 'placeholder' !== $recipe_visual['type'];
	$recipe_prep             = $primary_recipe ? vfh_field( 'vfh_prep', $primary_recipe->ID ) : 0;
	$recipe_cook             = $primary_recipe ? vfh_field( 'vfh_cook', $primary_recipe->ID ) : 0;
	$recipe_servings         = $primary_recipe ? vfh_field( 'vfh_servings', $primary_recipe->ID ) : 0;
	$recipe_minutes          = ( is_numeric( $recipe_prep ) ? (int) $recipe_prep : 0 ) + ( is_numeric( $recipe_cook ) ? (int) $recipe_cook : 0 );
	$recipe_servings         = is_numeric( $recipe_servings ) ? (int) $recipe_servings : 0;
	$dish_archive_url        = get_post_type_archive_link( 'vfh_dish' );
	$dish_archive_url        = $dish_archive_url ? $dish_archive_url : $atlas_url;
	?>
<article class="vfh-dish-article" aria-label="<?php echo esc_attr( $name ); ?>">
<section class="dish-hero" aria-labelledby="dish-title">
<div class="hero-grid">
	<div class="hero-copy">
	<nav class="dish-breadcrumb" aria-label="<?php echo esc_attr( vfh_lang() === 'vi' ? 'Đường dẫn' : 'Breadcrumb' ); ?>">
	<a href="<?php echo esc_url( $dish_archive_url ); ?>"><?php echo esc_html( vfh_dish_copy( 'all_dishes' ) ); ?></a>
	<span aria-hidden="true">/</span>
	<?php if ( '' !== $breadcrumb_region['url'] ) : ?>
		<a href="<?php echo esc_url( $breadcrumb_region['url'] ); ?>"><?php echo esc_html( $breadcrumb_region['label'] ); ?></a>
	<?php else : ?>
		<span><?php echo esc_html( $breadcrumb_region['label'] ); ?></span>
	<?php endif; ?>
	</nav>
	<h1 id="dish-title" class="vfh-detail-title"><span class="vfh-detail-title__primary"><?php echo esc_html( $dish_title_parts[0] ); ?></span>
	<?php
	if ( $dish_title_parts[1] ) :
		?>
		<span class="vfh-detail-title__subtitle"><?php echo esc_html( $dish_title_parts[1] ); ?></span><?php endif; ?></h1>
	<?php
	if ( $excerpt ) :
		?>
		<p class="hero-description"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
	<?php
	if ( $geo_place ) :
		?>
		<p class="hero-origin"><?php echo esc_html( $geo_place ); ?></p><?php endif; ?>
	<div class="hero-buttons">
	<?php if ( $primary_recipe ) : ?>
	<a class="btn-ivory" href="<?php echo esc_url( get_permalink( $primary_recipe->ID ) ); ?>"><?php echo esc_html( vfh_dish_copy( 'go_recipe' ) ); ?></a>
	<?php endif; ?>
	<?php
	if ( $has_story ) :
		?>
		<a class="subtle-link" href="#dish-story"><?php echo esc_html( vfh_dish_copy( 'read_story' ) ); ?></a>
		<?php
	elseif ( $ingredients ) :
		?>
		<a class="subtle-link" href="#dish-ingredients"><?php echo esc_html( vfh_dish_copy( 'inside' ) ); ?></a><?php endif; ?>
	</div>
	</div>
	<div class="hero-art<?php echo esc_attr( $dish_has_photo ? ' has-editorial-photo' : '' ); ?>">
	<?php echo vfh_dish_image_html( $dish_detail_id, 'hero-bowl', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</div>
</section>
	<?php if ( $has_story || $ingredients || $is_pho || $recipes ) : ?>
<nav class="chapter-nav" aria-label="<?php echo esc_attr( vfh_lang() === 'vi' ? 'Các mục trong bài' : 'On this page' ); ?>"><div class="chapter-nav-inner">
		<?php
		if ( $has_story ) :
			?>
			<a href="#dish-story"><?php echo esc_html( vfh_dish_copy( 'story' ) ); ?></a><?php endif; ?>
		<?php
		if ( $ingredients ) :
			?>
			<?php if ( 'vi' === vfh_lang() ) : ?>
				<a href="#dish-ingredients" aria-label="<?php echo esc_attr( vfh_dish_copy( 'inside' ) ); ?>"><span class="chapter-label-full"><?php echo esc_html( vfh_dish_copy( 'inside' ) ); ?></span><span class="chapter-label-short" aria-hidden="true">Thành phần</span></a>
			<?php else : ?>
				<a href="#dish-ingredients" aria-label="<?php echo esc_attr( vfh_dish_copy( 'inside' ) ); ?>"><span class="chapter-label-full"><?php echo esc_html( vfh_dish_copy( 'inside' ) ); ?></span></a>
			<?php endif; ?>
		<?php endif; ?>
		<?php
		if ( $is_pho ) :
			?>
			<a href="#dish-regions"><?php echo esc_html( vfh_dish_copy( 'variations' ) ); ?></a><?php endif; ?>
		<?php
		if ( $recipes ) :
			?>
			<a href="#dish-recipe"><?php echo esc_html( vfh_dish_copy( 'recipe' ) ); ?></a><?php endif; ?>
</div></nav>
<?php endif; ?>
	<?php if ( $has_story ) : ?>
<section class="story-section section-pad" id="dish-story" aria-labelledby="dish-story-heading">
<div class="section-shell story-flow">
	<div class="story-heading-group">
	<span class="kicker"><?php echo esc_html( $region_name ); ?></span>
	<h2 id="dish-story-heading"><?php echo esc_html( vfh_dish_copy( 'story_head' ) ); ?><em><?php echo esc_html( vfh_dish_copy( 'story_accent' ) ); ?></em></h2>
	</div>
	<div class="story-text story-body">
		<?php echo $story_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress the_content filtered HTML. ?>
		<?php
		if ( $source_url ) :
			?>
			<a class="source-link" href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( vfh_dish_copy( 'source' ) ); ?><span aria-hidden="true"> ↗</span><span class="screen-reader-text"><?php echo esc_html( 'vi' === vfh_lang() ? ' (mở tab mới)' : ' (opens in new tab)' ); ?></span></a><?php endif; ?>
	</div>
</div>
</section>
<?php endif; ?>
	<?php if ( $ingredients ) : ?>
<section class="anatomy-section section-pad" id="dish-ingredients" aria-labelledby="dish-ingredients-heading"><div class="section-shell">
<div class="center-heading"><h2 id="dish-ingredients-heading"><span><?php echo esc_html( vfh_dish_copy( 'inside_head' ) ); ?></span> <em><?php echo esc_html( vfh_dish_copy( 'inside_accent' ) ); ?></em></h2><p><?php echo esc_html( vfh_dish_copy( 'inside_lead' ) ); ?></p></div>
<div class="anatomy-layout<?php echo esc_attr( $ingredients_have_images ? ' has-ingredient-images' : ' no-ingredient-images' ); ?>">
		<?php
		if ( $ingredients_have_images ) :
			?>
			<div class="anatomy-image" data-dish-ingredient-stage>
	<div class="anatomy-media" data-dish-ingredient-media>
			<?php foreach ( $ingredients as $index => $ingredient ) : ?>
	<div class="anatomy-media-frame<?php echo 0 === $index ? ' is-current' : ''; ?><?php echo ! empty( $ingredient['image_id'] ) ? ' has-ingredient-cutout' : ' has-fallback-photo'; ?>" data-dish-ingredient-frame="<?php echo esc_attr( (string) $index ); ?>"
				<?php
				if ( 0 !== $index ) :
					?>
		hidden<?php endif; ?>>
				<?php
				if ( ! empty( $ingredient['image_id'] ) ) :
					?>
					<?php echo vfh_dish_ingredient_image_html( $dish_detail_id, $ingredient ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php
else :
	?>
					<span class="ingredient-no-image"><?php echo esc_html( $ingredient['label'] ); ?></span><?php endif; ?>
	</div>
	<?php endforeach; ?>
	</div>
	</div><?php endif; ?>
	<div class="ingredient-panel" data-dish-ingredient-panel role="group" aria-label="<?php echo esc_attr( vfh_dish_copy( 'ingredients' ) ); ?>">
		<?php foreach ( $ingredients as $index => $ingredient ) : ?>
	<button
		class="ingredient-row<?php echo 0 === $index ? ' is-active' : ''; ?>"
		type="button"
		data-dish-ingredient
		data-ingredient-index="<?php echo esc_attr( (string) $index ); ?>"
		data-note="<?php echo esc_attr( $ingredient['note'] ); ?>"
		aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>"
		aria-controls="dish-ingredient-description"><span class="ing-main"><?php echo esc_html( $ingredient['label'] ); ?></span><span class="ing-indicator" aria-hidden="true"></span></button>
	<?php endforeach; ?>
	<div class="ingredient-description" id="dish-ingredient-description" aria-live="polite"><span data-dish-ing-name><?php echo esc_html( $ingredients[0]['label'] ); ?></span><p data-dish-ing-note><?php echo esc_html( $ingredients[0]['note'] ); ?></p></div>
	</div>
</div>
</div></section>
<?php endif; ?>
	<?php if ( $is_pho ) : ?>
<section class="regional-section section-pad" id="dish-regions" aria-labelledby="dish-regions-heading"><div class="regional-glow" aria-hidden="true"></div><div class="section-shell regional-shell"><div class="regional-top"><span class="kicker"><?php echo esc_html( vfh_dish_copy( 'variations' ) ); ?></span><span class="regional-count"><?php echo esc_html( vfh_dish_copy( 'region_range' ) ); ?></span></div>
<div class="regional-header"><h2 id="dish-regions-heading"><span><?php echo esc_html( vfh_dish_copy( 'regions_head' ) ); ?></span><em><?php echo esc_html( vfh_dish_copy( 'regions_accent' ) ); ?></em></h2><p><?php echo esc_html( vfh_dish_copy( 'regions_intro' ) ); ?></p></div>
<div class="region-compare"><article><span class="region-ordinal"><?php echo esc_html( vfh_dish_copy( 'north_ordinal' ) ); ?></span><h3><?php echo esc_html( vfh_dish_copy( 'north' ) ); ?></h3><p><?php echo esc_html( vfh_dish_copy( 'northern_desc' ) ); ?></p></article><article><span class="region-ordinal"><?php echo esc_html( vfh_dish_copy( 'south_ordinal' ) ); ?></span><h3><?php echo esc_html( vfh_dish_copy( 'south' ) ); ?></h3><p><?php echo esc_html( vfh_dish_copy( 'southern_desc' ) ); ?></p></article></div>
<div class="regional-source"><?php echo esc_html( vfh_dish_copy( 'variation_note' ) ); ?></div>
</div></section>
<?php endif; ?>
	<?php if ( $primary_recipe ) : ?>
<section class="recipe-section section-pad" id="dish-recipe" aria-labelledby="dish-recipe-heading"><div class="section-shell">
<div class="dish-recipe-card<?php echo esc_attr( $recipe_has_visual ? ' has-recipe-photo' : ' no-recipe-photo' ); ?>">
		<?php
		if ( $recipe_has_visual ) :
			?>
			<div class="dish-recipe-card__visual<?php echo 'photo' === $recipe_visual['type'] ? ' has-editorial-photo' : ''; ?>">
			<?php echo $recipe_visual['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Media Resolver returns escaped image markup. ?>
</div><?php endif; ?>
<div class="dish-recipe-card__content">
	<span class="kicker"><?php echo esc_html( vfh_dish_copy( 'recipe' ) ); ?></span>
	<h2 id="dish-recipe-heading"><?php echo esc_html( vfh_dish_copy( 'kitchen_head' ) ); ?></h2>
		<?php $related_recipe_title = vfh_detail_title_parts( get_the_title( $primary_recipe->ID ) ); ?>
		<?php if ( $related_recipe_title[1] ) : ?>
			<h3 class="dish-recipe-card__name"><span><?php echo esc_html( $related_recipe_title[0] ); ?></span> <span class="vfh-detail-title__subtitle"><?php echo esc_html( $related_recipe_title[1] ); ?></span></h3>
		<?php else : ?>
			<h3 class="dish-recipe-card__name"><span><?php echo esc_html( $related_recipe_title[0] ); ?></span></h3>
		<?php endif; ?>
		<?php $recipe_excerpt = trim( wp_strip_all_tags( get_the_excerpt( $primary_recipe->ID ) ) ); ?>
		<?php
		if ( $recipe_excerpt ) :
			?>
			<p><?php echo esc_html( $recipe_excerpt ); ?></p><?php endif; ?>
		<?php if ( $recipe_prep > 0 || $recipe_cook > 0 || $recipe_servings > 0 ) : ?>
	<dl class="dish-recipe-card__facts">
			<?php
			if ( $recipe_prep > 0 ) :
				?>
				<div class="vfh-detail-fact--prep"><dt><?php echo esc_html( vfh_recipe_ui( 'prep' ) ); ?></dt><dd><?php echo esc_html( vfh_recipe_duration( $recipe_prep ) ); ?></dd></div><?php endif; ?>
			<?php
			if ( $recipe_cook > 0 ) :
				?>
				<div class="vfh-detail-fact--cook"><dt><?php echo esc_html( vfh_recipe_ui( 'cook' ) ); ?></dt><dd><?php echo esc_html( vfh_recipe_duration( $recipe_cook ) ); ?></dd></div><?php endif; ?>
			<?php
			if ( $recipe_prep > 0 && $recipe_cook > 0 ) :
				?>
				<div class="vfh-detail-fact--total"><dt><?php echo esc_html( vfh_recipe_ui( 'total' ) ); ?></dt><dd><?php echo esc_html( vfh_recipe_duration( $recipe_minutes ) ); ?></dd></div><?php endif; ?>
			<?php
			if ( $recipe_servings > 0 ) :
				?>
				<div class="vfh-detail-fact--servings"><dt><?php echo esc_html( vfh_recipe_ui( 'servings' ) ); ?></dt><dd><?php echo esc_html( (string) $recipe_servings ); ?></dd></div><?php endif; ?>
	</dl>
	<?php endif; ?>
	<a class="btn-recipe" href="<?php echo esc_url( get_permalink( $primary_recipe->ID ) ); ?>"><?php echo esc_html( vfh_dish_copy( 'go_recipe' ) ); ?></a>
		<?php
		if ( count( $recipes ) > 1 ) :
			?>
			<h3 class="recipe-more-heading"><?php echo esc_html( vfh_dish_copy( 'more_recipes' ) ); ?></h3><ul class="recipe-more-list">
			<?php
			foreach ( array_slice( $recipes, 1 ) as $recipe ) :
				?>
			<li><a href="<?php echo esc_url( get_permalink( $recipe->ID ) ); ?>"><?php echo esc_html( get_the_title( $recipe->ID ) ); ?></a></li><?php endforeach; ?></ul><?php endif; ?>
</div>
</div>
</div></section>
<?php endif; ?>
	<?php if ( $related ) : ?>
<section class="related-section section-pad" id="dish-related" aria-labelledby="dish-related-heading"><div class="section-shell"><div class="related-head"><div><span class="kicker"><?php echo esc_html( vfh_dish_copy( 'related_sub' ) ); ?></span><h2 id="dish-related-heading"><?php echo esc_html( vfh_dish_copy( 'related_head' ) ); ?></h2></div><a class="related-side" href="<?php echo esc_url( $dish_archive_url ); ?>"><?php echo esc_html( vfh_dish_copy( 'all_dishes' ) ); ?></a></div>
<div class="related-grid">
		<?php
		foreach ( $related as $related_post ) :
			$related_terms  = get_the_terms( $related_post->ID, 'vfh_region' );
			$related_region = is_array( $related_terms ) && $related_terms ? $related_terms[0]->name : $region_label;
			?>
	<article class="related-dish"><a class="related-dish__link" href="<?php echo esc_url( get_permalink( $related_post->ID ) ); ?>">
	<span class="related-image"><?php echo vfh_dish_image_html( $related_post->ID, 'related-dish-photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<span class="related-dish__body"><span class="related-dish__region"><?php echo esc_html( $related_region ); ?></span><span class="related-dish__title"><?php echo esc_html( vfh_dish_local_name( $related_post->ID ) ); ?></span><span class="related-dish__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $related_post->ID ), 14 ) ); ?></span></span>
	</a></article>
		<?php endforeach; ?>
</div></div></section>
	<?php endif; ?>
</article>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
