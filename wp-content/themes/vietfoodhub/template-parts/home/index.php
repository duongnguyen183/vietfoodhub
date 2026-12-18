<?php
/**
 * Render the culinary Atlas on the homepage.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$dishes       = vfh_atlas_home_dishes();
$regions      = array( 'north', 'central', 'south' );
$total_dishes = array_sum( array_map( 'count', $dishes ) );
// Selected Post IDs control hero/featured/supporting placement. Titles and links
// are resolved from the current published VI/EN Dish, not from legacy R2 labels.
?>
<main id="main-content" class="vfh-a" data-vfh-atlas data-region="intro" lang="<?php echo esc_attr( vfh_lang() ); ?>">
	<div class="vfh-a__journey">
	<div class="vfh-a__camera" data-map-camera>
		<div class="vfh-a__atmosphere" aria-hidden="true"></div>
		<div
			class="vfh-a__map-camera"
			data-map-art
			role="img"
			aria-label="<?php echo esc_attr( vfh_lang() === 'vi' ? 'Bản đồ Việt Nam với quần đảo Hoàng Sa và Trường Sa' : 'Map of Vietnam showing the Paracel and Spratly archipelagos' ); ?>">
		<?php
		// Original silhouette with updated regional editorial masks (see geo QA). Static SVG owned by this theme.
		require get_template_directory() . '/assets/images/atlas/vietnam-regions.svg';
		?>
		</div>
		<div class="vfh-a__controls">
		<nav class="vfh-a__region-nav" aria-label="<?php echo esc_attr( vfh_atlas_home_copy( 'select_region' ) ); ?>">
		<?php foreach ( $regions as $key ) : ?>
			<a href="#vfh-region-<?php echo esc_attr( $key ); ?>" data-region-link="<?php echo esc_attr( $key ); ?>">
			<span class="vfh-a__nav-full"><?php echo esc_html( vfh_atlas_home_copy( $key ) ); ?></span><span class="vfh-a__nav-short"><?php echo esc_html( vfh_atlas_home_copy( $key . '_short' ) ); ?></span>
			</a>
		<?php endforeach; ?>
		</nav>
		<button class="vfh-a__reduce" type="button" data-reduce-motion aria-pressed="false"><?php echo esc_html( vfh_atlas_home_copy( 'motion' ) ); ?></button>
		</div>
		<div class="vfh-a__feedback" role="status" aria-live="polite" aria-atomic="true" data-atlas-feedback hidden></div>
		<div class="vfh-a__geo-guide" aria-hidden="true"><svg data-geo-connector xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none"><path data-geo-path></path><circle data-geo-ring r="8"></circle><circle data-geo-dot r="3"></circle></svg><span class="vfh-a__geo-label" data-geo-label></span></div>
		<div class="vfh-a__map-pins" role="group" aria-label="<?php echo esc_attr( vfh_atlas_home_copy( 'select_region' ) ); ?>">
		<?php foreach ( $regions as $key ) : ?>
			<a
				class="vfh-a__pin vfh-a__pin--<?php echo esc_attr( $key ); ?>"
				href="#vfh-region-<?php echo esc_attr( $key ); ?>"
				aria-label="<?php echo esc_attr( vfh_atlas_home_copy( $key ) ); ?>"><span aria-hidden="true"></span></a>
		<?php endforeach; ?>
		</div>
		<div class="vfh-a__progress" aria-hidden="true"><span data-progress-text>00 / 03</span></div>
	<div class="vfh-a__scenes" data-atlas-scenes>
		<section class="vfh-a__scene vfh-a__scene--intro is-active" id="vfh-opening" data-atlas-scene="intro" aria-labelledby="vfh-title">
		<div class="vfh-a__scene-inner">
			<div class="vfh-a__intro-ghost" aria-hidden="true">VIETNAM</div>
			<div class="vfh-a__intro-copy">
			<span class="vfh-a__kicker"><?php echo esc_html( vfh_atlas_home_copy( 'first_taste_overline' ) ); ?></span>
			<h1 id="vfh-title" tabindex="-1"><span class="vfh-a__reveal"><span class="vfh-a__reveal-inner"><?php echo esc_html( vfh_atlas_home_copy( 'intro_a' ) ); ?></span></span><span class="vfh-a__reveal"><span class="vfh-a__reveal-inner"><em><?php echo esc_html( vfh_atlas_home_copy( 'intro_b' ) ); ?></em></span></span></h1>
			<p><?php echo esc_html( vfh_atlas_home_copy( 'intro_body' ) ); ?></p>
			<a class="vfh-a__start" href="#vfh-region-north"><?php echo esc_html( vfh_atlas_home_copy( 'start' ) ); ?></a>
			</div>
			<div class="vfh-a__first-bowl-origin" data-first-bowl-origin>
			<div class="vfh-a__first-bowl" data-first-bowl aria-hidden="true">
				<div class="vfh-a__first-bowl-picture" data-first-bowl-picture>
				<?php
				if ( ! empty( $dishes['north'][0] ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper returns wp_kses-filtered img markup.
					echo vfh_atlas_photo_html( $dishes['north'][0], true, 'vfh-a__first-bowl-picture' );
					if ( vfh_atlas_is_steaming_dish( $dishes['north'][0] ) ) {
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup with escaped attributes from the reviewed helper.
						echo vfh_atlas_steam_markup( 'vfh-a__first-steam' );
					}
				}
				?>
				</div>
			</div>
			</div>
			<?php
			if ( ! empty( $dishes['north'][0] ) ) :
				?>
				<div class="vfh-a__first-bowl-caption" aria-hidden="true"><strong><?php echo esc_html( vfh_collection_dish_names( $dishes['north'][0]['title'], $dishes['north'][0]['native_title'] ?? '', vfh_lang() )[0] ); ?></strong><span><?php echo esc_html( $dishes['north'][0]['place'] ); ?> · <?php echo esc_html( vfh_lang() === 'vi' ? 'MÓN ĐẦU TIÊN' : 'THE FIRST TASTE' ); ?></span></div><?php endif; ?>
			<div class="vfh-a__intro-foot" aria-hidden="true"><?php echo esc_html( vfh_atlas_dish_count_copy( $total_dishes, 'total' ) ); ?></div>
			<div class="vfh-a__cue"><?php echo esc_html( vfh_atlas_home_copy( 'scroll' ) ); ?> <span aria-hidden="true">↓</span></div>
		</div>
		</section>
		<?php foreach ( $regions as $region_index => $key ) : ?>
		<section
			class="vfh-a__scene vfh-a__scene--region vfh-a__scene--<?php echo esc_attr( $key ); ?> vfh-a__scene--count-<?php echo esc_attr( min( 3, count( $dishes[ $key ] ) ) ); ?>"
			id="vfh-region-<?php echo esc_attr( $key ); ?>"
			data-atlas-scene="<?php echo esc_attr( $key ); ?>"
			aria-labelledby="vfh-title-<?php echo esc_attr( $key ); ?>">
		<div class="vfh-a__scene-inner">
			<div class="vfh-a__ghost" aria-hidden="true"><?php echo esc_html( vfh_atlas_home_copy( 'ghost_' . $key ) ); ?></div>
			<header class="vfh-a__chapter-head">
			<span class="vfh-a__kicker"><?php echo esc_html( sprintf( '%02d / 03', $region_index + 1 ) ); ?> · <?php echo esc_html( vfh_atlas_home_copy( 'chapter_intro' ) ); ?></span>
			<h2 id="vfh-title-<?php echo esc_attr( $key ); ?>" tabindex="-1"><?php echo esc_html( vfh_atlas_home_copy( 'chapter_' . $key ) ); ?></h2>
			<p class="vfh-a__chapter-mood"><?php echo esc_html( vfh_atlas_home_copy( 'mood_' . $key ) ); ?></p>
			<p class="vfh-a__chapter-description"><?php echo esc_html( vfh_atlas_home_copy( $key . '_desc' ) ); ?></p>
			<p class="vfh-a__usage-hint"><?php echo esc_html( vfh_atlas_home_copy( 'discover_hint' ) ); ?></p>
			</header>
			<?php
			if ( empty( $dishes[ $key ] ) ) :
				?>
				<p class="vfh-a__usage-hint"><?php echo esc_html( vfh_lang() === 'vi' ? 'Hiện chưa có món đã xuất bản ở miền này.' : 'No selected dishes are currently published in this region.' ); ?></p><?php endif; ?>
			<div
				class="vfh-a__flow-map"
				role="img"
				aria-label="<?php echo esc_attr( ( vfh_lang() === 'vi' ? 'Bản đồ Việt Nam, nổi bật ' : 'Map of Vietnam highlighting ' ) . vfh_atlas_home_copy( $key ) ); ?>">
				<?php
				// Static regional context for readable flow/no-JS; the pinned camera remains shared.
				require get_template_directory() . '/assets/images/atlas/vietnam-regions.svg';
				?>
			</div>
			<div class="vfh-a__desktop-foods" aria-label="<?php echo esc_attr( vfh_atlas_home_copy( $key ) ); ?>">
			<?php
			foreach ( $dishes[ $key ] as $i => $dish ) :
				$tier = 0 === $i ? 'hero' : ( $i <= 3 ? 'featured' : 'support' );
				vfh_atlas_food_markup( $dish, 'vfh-a__food--desktop vfh-a__food--cinematic vfh-a__food--tier-' . $tier . ' vfh-a__food--i' . $i, $i, '--delay:' . ( $i * 0.045 ) . 's' );
			endforeach;
			?>
			</div>
			<div class="vfh-a__mobile-foods">
			<div class="vfh-a__mobile-featured">
				<?php
				foreach ( array_slice( $dishes[ $key ], 0, 2 ) as $i => $dish ) :
					vfh_atlas_food_markup( $dish, 'vfh-a__food--mobile-feature vfh-a__food--feature-' . $i . ' vfh-a__food--mobile-cinematic', $i );
				endforeach;
				?>
			</div>
			<?php
			// Only the remaining dishes belong in the mobile quick rail.
			// With one or two dishes, the featured artwork IS the full selection.
			$more_dishes = array_slice( $dishes[ $key ], 2 );
			if ( $more_dishes ) :
				?>
			<div class="vfh-a__mobile-strip" data-quick-rail>
				<div class="vfh-a__strip-title">
				<span><?php echo esc_html( vfh_atlas_more_dishes_copy( count( $more_dishes ) ) ); ?></span>
				<?php
				if ( count( $more_dishes ) > 3 ) :
					?>
					<span class="vfh-a__swipe-hint"><?php echo esc_html( vfh_atlas_home_copy( 'swipe_more' ) ); ?></span><?php endif; ?>
				<button
					type="button"
					class="vfh-a__strip-nav"
					data-strip-nav
					data-next-label="<?php echo esc_attr( vfh_atlas_home_copy( 'strip_next' ) ); ?>"
					data-prev-label="<?php echo esc_attr( vfh_atlas_home_copy( 'strip_prev' ) ); ?>"
					aria-label="<?php echo esc_attr( vfh_atlas_home_copy( 'strip_next' ) ); ?>"
					aria-controls="vfh-track-<?php echo esc_attr( $key ); ?>"><span aria-hidden="true">→</span></button>
				</div>
				<div
					class="vfh-a__thumb-track"
					id="vfh-track-<?php echo esc_attr( $key ); ?>"
					role="region"
					tabindex="0"
					aria-label="<?php echo esc_attr( vfh_atlas_more_dishes_copy( count( $more_dishes ) ) . ' · ' . vfh_atlas_home_copy( $key ) ); ?>">
				<?php
				foreach ( $more_dishes as $i => $dish ) :
					vfh_atlas_food_markup( $dish, 'vfh-a__food--thumb', $i + 2 );
				endforeach;
				?>
				</div>
			</div>
			<?php endif; ?>
			</div>
			<p class="vfh-a__scene-foot"><?php echo esc_html( vfh_atlas_home_copy( $key ) ); ?> <span><?php echo esc_html( sprintf( '%02d / 03', $region_index + 1 ) ); ?></span></p>
		</div>
		</section>
		<?php endforeach; ?>
	</div>
	</div><!-- /sticky stage -->
	<div class="vfh-a__scroll-markers" aria-hidden="true">
		<span class="vfh-a__scroll-marker" data-scroll-marker="intro" id="vfh-scroll-intro"></span>
		<span class="vfh-a__scroll-marker" data-scroll-marker="north" id="vfh-scroll-north"></span>
		<span class="vfh-a__scroll-marker" data-scroll-marker="central" id="vfh-scroll-central"></span>
		<span class="vfh-a__scroll-marker" data-scroll-marker="south" id="vfh-scroll-south"></span>
	</div>
	</div>
	<section class="vfh-a__end" aria-labelledby="vfh-atlas-end-title">
		<h2 id="vfh-atlas-end-title"><?php echo esc_html( vfh_atlas_home_copy( 'end_heading' ) ); ?></h2>
		<p><?php echo esc_html( vfh_atlas_home_copy( 'end_body' ) ); ?></p>
		<div class="vfh-a__end-actions">
			<?php $end_dish_url = get_post_type_archive_link( 'vfh_dish' ); ?>
			<a href="<?php echo esc_url( $end_dish_url ? $end_dish_url : ( function_exists( 'pll_home_url' ) ? pll_home_url( vfh_lang() ) : home_url( '/' ) ) ); ?>"><?php echo esc_html( vfh_atlas_home_copy( 'all_dishes' ) ); ?></a>
			<?php $end_recipe_url = get_post_type_archive_link( 'vfh_recipe' ); ?>
			<a href="<?php echo esc_url( $end_recipe_url ? $end_recipe_url : ( function_exists( 'pll_home_url' ) ? pll_home_url( vfh_lang() ) : home_url( '/' ) ) ); ?>"><?php echo esc_html( vfh_atlas_home_copy( 'end_recipes' ) ); ?></a>
		</div>
	</section>
</main>
