<?php
/**
 * VietFoodHub curated culinary Atlas. Editorial entries are WordPress Dish posts.
 * Curated Post IDs, Polylang links and validated Media Library cutouts are the only source.
 * No fixed 24-dish catalog or R2 mapping remains in the rendering path.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'VFH_ATLAS_CURATOR_VERSION' ) ) {
	define( 'VFH_ATLAS_CURATOR_VERSION', 300 ); }

/**
 * Get a localized homepage Atlas label.
 *
 * @param string $key Interface label key.
 */
function vfh_atlas_home_copy( $key ) {
	$ui       = array(
		'vi' => array(
			'eyebrow'              => 'BẢN ĐỒ ẨM THỰC VIỆT NAM',
			'intro_a'              => 'Một đất nước.',
			'intro_b'              => 'Ngàn hương vị.',
			'intro_body'           => 'Khám phá Việt Nam, qua từng món ăn.',
			'first_taste_overline' => 'BẢN ĐỒ ẨM THỰC SỐNG ĐỘNG',
			'first_taste_foot'     => '',
			'chapter_intro'        => 'HƯƠNG VỊ BA MIỀN',
			'chapter_north'        => 'MIỀN BẮC',
			'chapter_central'      => 'MIỀN TRUNG',
			'chapter_south'        => 'MIỀN NAM',
			'ghost_north'          => 'BẮC',
			'ghost_central'        => 'TRUNG',
			'ghost_south'          => 'NAM',
			'mood_north'           => 'Sương sớm Hà Nội',
			'mood_central'         => 'Lửa của di sản',
			'mood_south'           => 'Nắng chiều phương Nam',
			'start'                => 'Bắt đầu hành trình',
			'north'                => 'Miền Bắc',
			'north_short'          => 'Miền Bắc',
			'central_short'        => 'Miền Trung',
			'south_short'          => 'Miền Nam',
			'end_heading'          => 'Hành trình hương vị vẫn tiếp tục.',
			'end_body'             => 'Khám phá món ăn yêu thích hoặc thử nấu chúng tại nhà.',
			'end_recipes'          => 'Khám phá công thức',
			'central'              => 'Miền Trung',
			'south'                => 'Miền Nam',
			'north_desc'           => 'Thanh tao, hài hòa và đậm dấu ấn phố xưa.',
			'central_desc'         => 'Đậm đà, nhiều tầng hương vị và đầy bản sắc.',
			'south_desc'           => 'Hào sảng, tươi mới và đầy màu sắc.',
			'select_region'        => 'Chọn miền ẩm thực',
			'explore'              => 'Khám phá món ăn',
			'ready'                => 'Đọc câu chuyện món ăn',
			'pending'              => 'Câu chuyện đang được biên tập',
			'all_eight'            => '',
			'region_intro'         => 'KHÁM PHÁ ẨM THỰC BA MIỀN',
			'scroll'               => 'CUỘN ĐỂ KHÁM PHÁ',
			'location'             => 'Bản đồ đất liền Việt Nam · phân vùng mang tính biên tập',
			'recipe_link'          => 'Xem công thức nấu ăn',
			'all_dishes'           => 'Xem tất cả món ăn',
			'motion'               => 'Giảm chuyển động',
			'next'                 => 'Chặng tiếp theo',
			'coming_soon'          => 'Sắp có bài',
			'map_discovery'        => 'Địa điểm của món trên bản đồ',
			'discover_hint'        => 'Chọn món để đọc câu chuyện. Bản đồ thể hiện ba miền ẩm thực.',
			'swipe_hint'           => '',
			'strip_next'           => 'Xem các món tiếp theo',
			'strip_prev'           => 'Xem các món trước',
			'pending_feedback'     => 'Câu chuyện đang được biên tập',
			'swipe_more'           => 'Vuốt để xem thêm',
		),
		'en' => array(
			'eyebrow'              => 'VIETNAM FOOD ATLAS',
			'intro_a'              => 'One country.',
			'intro_b'              => 'A thousand flavors.',
			'intro_body'           => 'Discover Vietnam, one dish at a time.',
			'first_taste_overline' => 'A LIVING FOOD ATLAS',
			'first_taste_foot'     => '',
			'chapter_intro'        => 'A COUNTRY YOU CAN TASTE',
			'chapter_north'        => 'THE NORTH',
			'chapter_central'      => 'CENTRAL VIETNAM',
			'chapter_south'        => 'THE SOUTH',
			'ghost_north'          => 'NORTH',
			'ghost_central'        => 'CENTRAL',
			'ghost_south'          => 'SOUTH',
			'mood_north'           => 'Morning Mist',
			'mood_central'         => 'The Fire of Heritage',
			'mood_south'           => 'Golden Afternoon',
			'start'                => 'Begin the journey',
			'north'                => 'Northern Vietnam',
			'north_short'          => 'North',
			'central_short'        => 'Central',
			'south_short'          => 'South',
			'end_heading'          => 'Continue your journey.',
			'end_body'             => 'Discover more dishes or try cooking them at home.',
			'end_recipes'          => 'Find a recipe',
			'central'              => 'Central Vietnam',
			'south'                => 'Southern Vietnam',
			'north_desc'           => 'Delicate balance, rich traditions, and comforting street food.',
			'central_desc'         => 'Bold flavors and culinary character at every turn.',
			'south_desc'           => 'Fresh, generous, colorful and full of life.',
			'select_region'        => 'Choose a culinary region',
			'explore'              => 'Explore the dish',
			'ready'                => 'Read the dish story',
			'pending'              => 'Story coming soon',
			'all_eight'            => '',
			'region_intro'         => 'EXPLORE VIETNAM BY TASTE',
			'scroll'               => 'SCROLL TO EXPLORE',
			'location'             => 'Vietnam mainland · editorial regional zones',
			'recipe_link'          => 'Explore the recipe',
			'all_dishes'           => 'Explore all dishes',
			'motion'               => 'Reduce motion',
			'next'                 => 'Next stop',
			'coming_soon'          => 'Coming soon',
			'map_discovery'        => 'Dish location on the map',
			'discover_hint'        => 'Choose a dish to read its story. The map highlights Vietnam’s three regions.',
			'swipe_hint'           => '',
			'strip_next'           => 'See next dishes',
			'strip_prev'           => 'See previous dishes',
			'pending_feedback'     => 'The dish story is being prepared',
			'swipe_more'           => 'Swipe for more',
		),
	);
	$language = vfh_lang();
	// Values that mention item totals must use the actually published curator
	// selection, including after a region is changed from eight items.
	if ( in_array( $key, array( 'first_taste_foot', 'all_eight', 'swipe_hint' ), true ) ) {
		static $selection_counts = null;
		if ( null === $selection_counts ) {
			$selected         = vfh_atlas_home_dishes();
			$selection_counts = array_map( 'count', $selected );
		}
		$total = array_sum( $selection_counts );
		if ( 'first_taste_foot' === $key ) {
			return vfh_atlas_dish_count_copy( $total, 'total' );
		}
		// The old all_eight/swipe_hint keys are kept for legacy templates.
		// A region-specific renderer should pass its own count directly to
		// vfh_atlas_dish_count_copy() instead of assuming every region has 8.
		$largest_region = max( $selection_counts['north'] ?? 0, $selection_counts['central'] ?? 0, $selection_counts['south'] ?? 0 );
		return vfh_atlas_dish_count_copy( $largest_region, 'swipe_hint' === $key ? 'swipe' : 'region' );
	}
	return $ui[ $language ][ $key ] ?? $key;
}

/**
 * Clean curated Atlas: only published bilingual WordPress Dishes, selected by
 * editors through Dishes → Homepage Atlas. No key-based image catalog or
 * inferred geography. The empty state remains safe before initial selection.
 */
/**
 * Reviewed mainland Vietnam SVG: an equirectangular editorial projection.
 * Calibrated against the existing SVG geometry (not a geocoding service).
 * This yields an approximate location within a simplified silhouette;
 * the browser verifies/snap-checks the matching region fill before display.
 *
 * @param float $latitude Latitude in decimal degrees.
 * @param float $longitude Longitude in decimal degrees.
 */
function vfh_atlas_project_geo_point( $latitude, $longitude ) {
	if ( ! is_numeric( $latitude ) || ! is_numeric( $longitude ) ) {
		return null;
	}
	$lat = (float) $latitude;
	$lng = (float) $longitude;
	if ( ! is_finite( $lat ) || ! is_finite( $lng ) || $lat < 8.3 || $lat > 23.5 || $lng < 102 || $lng > 110 ) {
		return null;
	}
	return array(
		'x' => round( ( $lng - 101.5 ) * 40.0, 3 ),
		'y' => round( ( 23.96 - $lat ) * 44.0, 3 ),
	);
}

/**
 * Get the curated Dish records for the homepage Atlas.
 */
function vfh_atlas_home_dishes() {
	$result = array(
		'north'   => array(),
		'central' => array(),
		'south'   => array(),
	);
	if ( ! function_exists( 'vfhc_get_atlas_view_data' ) ) {
		return $result;
	}
	$atlas = vfhc_get_atlas_view_data();
	if ( ! is_array( $atlas ) || empty( $atlas['regions'] ) ) {
		return $result;
	}
	$region_labels = array(
		'north'   => array(
			'vi' => 'Miền Bắc',
			'en' => 'Northern Vietnam',
			'x'  => 174.0,
			'y'  => 129.0,
		),
		'central' => array(
			'vi' => 'Miền Trung',
			'en' => 'Central Vietnam',
			'x'  => 263.0,
			'y'  => 355.0,
		),
		'south'   => array(
			'vi' => 'Miền Nam',
			'en' => 'Southern Vietnam',
			'x'  => 203.0,
			'y'  => 578.0,
		),
	);
	$lang          = vfh_lang();
	foreach ( $region_labels as $region => $fallback ) {
		$region_view = isset( $atlas['regions'][ $region ] ) && is_array( $atlas['regions'][ $region ] ) ? $atlas['regions'][ $region ] : array();
		$cards       = isset( $region_view['dishes'] ) && is_array( $region_view['dishes'] ) ? $region_view['dishes'] : array();
		$entries     = array();
		$seen        = array();
		foreach ( array_slice( $cards, 0, 8 ) as $dish ) {
			if ( ! is_array( $dish ) ) {
				continue;
			}
			$id = absint( $dish['id'] ?? 0 );
			if ( ! $id || isset( $seen[ $id ] ) || empty( $dish['eligible'] ) || ( $dish['region'] ?? '' ) !== $region || empty( $dish['image_id'] ) ) {
				continue;
			}
			$language_id = 'en' === $lang ? absint( $dish['en_id'] ) : $id;
			if ( ! $language_id || 'publish' !== get_post_status( $language_id ) ) {
				continue;
			}
			$seen[ $id ]     = true;
			$place           = function_exists( 'get_field' ) ? get_field( 'vfh_dish_place', $language_id ) : get_post_meta( $language_id, 'vfh_dish_place', true );
			$has_local_place = is_string( $place ) && '' !== trim( $place );
			$place           = $has_local_place ? trim( $place ) : $fallback[ $lang ];
			// Reviewed geographic origin is shared from the canonical VI Dish;
			// display labels can be localized independently on the EN Dish.
			$geo       = isset( $dish['geo'] ) && is_array( $dish['geo'] ) ? $dish['geo'] : array();
			$projected = ! empty( $geo['verified'] ) ? vfh_atlas_project_geo_point( $geo['latitude'], $geo['longitude'] ) : null;
			if ( $projected && ! $has_local_place ) {
				$place = (string) $geo['place'];
			}
			// Resolve display text from the actual published post in the visitor's language.
			// The curated option stores canonical VI IDs, not presentation titles.
			$localized_title = trim( wp_strip_all_tags( (string) get_the_title( $language_id ) ) );
			if ( '' === $localized_title ) {
				$localized_title = 'en' === $lang ? $dish['en'] : $dish['vi'];
			}
			$entries[] = array(
				'key'          => 'dish-' . $id,
				'region'       => $region,
				'image_id'     => absint( $dish['image_id'] ),
				'vi'           => $dish['vi'],
				'en'           => $dish['en'],
				'title'        => $localized_title,
				'native_title' => $dish['vi'],
				'url'          => get_permalink( $language_id ),
				'place'        => $place,
				// Coordinates derive ONLY from reviewed VI/EN shared SCF data.
				// The SVG renderer still checks the regional land fill; otherwise it falls back to its region marker.
				'x'            => $projected ? $projected['x'] : $fallback['x'],
				'y'            => $projected ? $projected['y'] : $fallback['y'],
				'geo_verified' => (bool) $projected,
			);
		}
		$hero_id = absint( $region_view['hero_id'] ?? 0 );
		foreach ( $entries as $index => $entry ) {
			if ( 'dish-' . $hero_id === $entry['key'] ) {
				if ( $index > 0 ) {
					array_unshift( $entries, array_splice( $entries, $index, 1 )[0] ); }
				break;
			}
		}
		$result[ $region ] = $entries;
	}
	return $result;
}

/**
 * Reflect the real selection size instead of repeating outdated 24/8 counts.
 *
 * @param int   $count Number of selected Dishes.
 * @param mixed $context Display context for the count label.
 */
function vfh_atlas_dish_count_copy( $count, $context = 'region' ) {
	$count = absint( $count );
	if ( 'total' === $context ) {
		return 'vi' === vfh_lang() ? sprintf( '%d MÓN · BA MIỀN · MỘT ĐẤT NƯỚC', $count ) : sprintf( '%d DISHES · THREE REGIONS · ONE COUNTRY', $count );
	}
	if ( 'swipe' === $context ) {
		return 'vi' === vfh_lang() ? sprintf( 'Vuốt để xem %d món', $count ) : sprintf( 'Swipe through %d dishes', $count );
	}
	return 'vi' === vfh_lang() ? sprintf( '%d MÓN ĐẶC SẮC', $count ) : sprintf( '%d REGIONAL DISHES', $count );
}

/**
 * Mobile rail count excludes the two dishes already visible as prominent artwork.
 *
 * @param int $count Number of selected Dishes.
 */
function vfh_atlas_more_dishes_copy( $count ) {
	$count = absint( $count );
	return 'vi' === vfh_lang() ? sprintf( '%d MÓN KHÁC', $count ) : sprintf( 1 === $count ? '%d MORE DISH' : '%d MORE DISHES', $count );
}

/**
 * Prefer the editor-selected Media Library cutout.
 *
 * @param mixed $dish Resolved Atlas Dish record.
 * @param bool  $priority Whether to prioritize image loading.
 * @param mixed $presentation Requested image presentation.
 */
function vfh_atlas_photo_html( $dish, $priority = false, $presentation = '' ) {
	$label = $dish['title'];
	// Accurate sizes for the cinematic food hierarchy avoid loading blurry 256px
	// artwork for the hero while retaining small 256px files for thumbnail rails.
	if ( 'vfh-a__first-bowl-picture' === $presentation ) {
		$sizes = '(max-width:700px) min(72vw, 285px), (max-height:760px) min(37vw, 65svh, 450px), (max-width:1199px) min(42vw, 66svh), min(43vw, 600px, 74svh)';
	} elseif ( false !== strpos( $presentation, 'food--thumb' ) ) {
		$sizes = '80px';
	} elseif ( false !== strpos( $presentation, 'food--tier-hero' ) ) {
		$sizes = '(max-width:1200px) min(22.5vw, 260px), min(23.7vw, 350px)';
	} elseif ( false !== strpos( $presentation, 'food--tier-featured' ) ) {
		$sizes = 'min(13.4vw, 195px)';
	} elseif ( false !== strpos( $presentation, 'food--tier-support' ) ) {
		$sizes = 'min(9.4vw, 135px)';
	} elseif ( false !== strpos( $presentation, 'food--mobile-feature' ) ) {
		$sizes = false !== strpos( $presentation, 'food--feature-0' ) ? 'min(34vw, 225px)' : 'min(29vw, 142px)';
	} else {
		$sizes = '(max-width: 700px) 165px, 280px';
	}
	$attributes = array(
		'class'    => 'vfh-a__food-img',
		'alt'      => $label,
		'decoding' => 'async',
		'loading'  => $priority ? 'eager' : 'lazy',
		'sizes'    => $sizes,
	);
	if ( $priority ) {
		$attributes['fetchpriority'] = 'high';
	}
	$image = $dish['image_id'] ? wp_get_attachment_image( $dish['image_id'], 'medium_large', false, $attributes ) : '';
	if ( ! $image ) {
		$image = '<img class="vfh-a__food-img" src="' . esc_url( get_theme_file_uri( 'assets/images/fallback.svg' ) ) . '" alt="' . esc_attr( $label ) . '" width="1200" height="900" loading="' . esc_attr( $attributes['loading'] ) . '" decoding="async"' . ( $priority ? ' fetchpriority="high"' : '' ) . '>';
	}
	// Keep the image-specific loading hints even on WordPress versions whose
	// general post HTML allowlist strips them. Do not change the global allowlist.
	return wp_kses(
		$image,
		array(
			'img' => array(
				'class'         => true,
				'alt'           => true,
				'src'           => true,
				'width'         => true,
				'height'        => true,
				'loading'       => true,
				'decoding'      => true,
				'fetchpriority' => true,
				'srcset'        => true,
				'sizes'         => true,
			),
		)
	);
}

/** Reviewed dishes usually served hot, resolved against the canonical VI dish title.
 * Atlas entry keys are WordPress IDs (dish-123), not R2 slugs. Exact allowlisting
 * avoids suggesting that every noodle or regional dish is served steaming.
 * Variants are explicitly reviewed; EN uses the same canonical Vietnamese name.
 *
 * @param mixed $dish Resolved Atlas Dish record.
 */
function vfh_atlas_is_steaming_dish( $dish ) {
	$hot_title_keys = array(
		'pho-bo',
		'bun-thang',
		'banh-da-cua',
		'banh-da-cua-hai-phong',
		'bun-bo-hue',
		'bun-ca-nha-trang',
		'hu-tieu',
		'hu-tieu-nam-vang',
		'bun-mam',
		'lau-mam',
		'bun-nuoc-leo',
		'bun-nuoc-leo-soc-trang',
	);
	$canonical_name = isset( $dish['native_title'] ) && is_string( $dish['native_title'] )
		? trim( $dish['native_title'] ) : '';
	return '' !== $canonical_name && in_array( sanitize_title( $canonical_name ), $hot_title_keys, true );
}

/** Soft translucent heat haze: no hard outlines, image generation or database writes.
 * Unique SVG gradient IDs prevent collisions between simultaneous Atlas cards.
 *
 * @param string $css_class CSS class for the generated markup.
 */
function vfh_atlas_steam_markup( $css_class ) {
	$allowed_classes = array( 'vfh-a__steam', 'vfh-a__first-steam' );
	if ( ! in_array( $css_class, $allowed_classes, true ) ) {
		return '';
	}
	$steam_id = wp_unique_id( 'vfh-heat-line-' );
	$mist_id  = wp_unique_id( 'vfh-heat-mist-' );
	return '<svg class="' . esc_attr( $css_class ) . '" viewBox="0 0 120 110" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">'
		. '<defs>'
		. '<linearGradient id="' . esc_attr( $steam_id ) . '" x1="0" y1="1" x2="0" y2="0">'
		. '<stop offset="0%" stop-color="#fff5ea" stop-opacity="0"/>'
		. '<stop offset="20%" stop-color="#fff5ea" stop-opacity=".20"/>'
		. '<stop offset="56%" stop-color="#f9eee4" stop-opacity=".15"/>'
		. '<stop offset="84%" stop-color="#f4ebe2" stop-opacity=".08"/>'
		. '<stop offset="100%" stop-color="#f4ebe2" stop-opacity="0"/>'
		. '</linearGradient>'
		. '<radialGradient id="' . esc_attr( $mist_id ) . '" cx="50%" cy="60%" r="62%">'
		. '<stop offset="0%" stop-color="#fff6ea" stop-opacity=".18"/>'
		. '<stop offset="68%" stop-color="#f8ede2" stop-opacity=".08"/>'
		. '<stop offset="100%" stop-color="#f8ede2" stop-opacity="0"/>'
		. '</radialGradient>'
		. '</defs>'
		// Slender staggered wisps with softened edges read warmer and more natural
		// than one white cloud or identical illustrated smoke curls.
		. '<g class="vfh-a__vapor vfh-a__vapor--one"><path d="M30 102 C27 92 27 81 31 71 C34 63 36 53 32 43 C29 34 29 22 36 10" stroke="url(#' . esc_attr( $steam_id ) . ')" stroke-width="9" fill="none" stroke-linecap="round"/></g>'
		. '<g class="vfh-a__vapor vfh-a__vapor--two"><path d="M50 104 C47 95 49 83 54 73 C58 65 59 55 55 46 C52 36 53 24 60 11" stroke="url(#' . esc_attr( $steam_id ) . ')" stroke-width="10.5" fill="none" stroke-linecap="round"/></g>'
		. '<g class="vfh-a__vapor vfh-a__vapor--three"><path d="M73 103 C70 93 72 84 77 74 C82 65 84 55 80 45 C77 34 79 23 86 9" stroke="url(#' . esc_attr( $steam_id ) . ')" stroke-width="8.5" fill="none" stroke-linecap="round"/></g>'
		. '<g class="vfh-a__vapor vfh-a__vapor--four"><path d="M92 101 C90 92 92 83 96 75 C100 67 101 57 98 48 C95 39 97 28 102 15" stroke="url(#' . esc_attr( $steam_id ) . ')" stroke-width="7" fill="none" stroke-linecap="round"/></g>'
		. '<ellipse class="vfh-a__vapor-base" cx="58" cy="101" rx="31" ry="10" fill="url(#' . esc_attr( $mist_id ) . ')"/>'
		. '</svg>';
}

/**
 * One-step navigation only for verified published Dish; no fake permalinks.
 *
 * @param mixed  $dish Resolved Atlas Dish record.
 * @param string $css_class CSS class for the generated markup.
 * @param int    $index Dish position in the Atlas.
 * @param mixed  $style Inline positioning style.
 * @param bool   $priority Whether to prioritize image loading.
 */
function vfh_atlas_food_markup( $dish, $css_class, $index = 0, $style = '', $priority = false ) {
	$published = ! empty( $dish['url'] );
	$tag       = $published ? 'a' : 'span';
	$kind      = 'dish';
	$is_hot    = vfh_atlas_is_steaming_dish( $dish );

	list( $display_title, $subtitle ) = vfh_collection_dish_names( $dish['title'], $dish['native_title'] ?? '', vfh_lang() );

	$accessible_label = $dish['title'];
	if ( $display_title !== $dish['title'] ) {
		$accessible_label = $display_title . ' — ' . $accessible_label;
	}
	$accessible_label .= ' · ' . $dish['place'] . ' · ' . vfh_atlas_home_copy( $published ? 'ready' : 'pending' );
	echo '<' . esc_html( $tag ) . ' class="vfh-a__food ' . esc_attr( $css_class ) . ( $published ? ' vfh-a__food--linked' : ' vfh-a__food--pending' ) . '"';
	echo ' data-food-key="' . esc_attr( $dish['key'] ) . '" data-geo-verified="' . ( ! empty( $dish['geo_verified'] ) ? 'true' : 'false' ) . '" data-pickup="' . esc_attr( $kind ) . '" data-steam="' . ( $is_hot ? 'true' : 'false' ) . '" data-geo-x="' . esc_attr( $dish['x'] ) . '" data-geo-y="' . esc_attr( $dish['y'] ) . '" data-geo-place="' . esc_attr( $dish['place'] ) . '" data-geo-title="' . esc_attr( $dish['title'] ) . '"';
	if ( $published ) {
		echo ' href="' . esc_url( $dish['url'] ) . '" aria-label="' . esc_attr( $accessible_label ) . '"';
	} else {
		// Progressive enhancement: static no-JS text; JS enables a meaningful
		// keyboard/pointer action to locate the dish without inventing a URL.
		echo ' data-availability="pending" data-pending-message="' . esc_attr( vfh_atlas_home_copy( 'pending_feedback' ) ) . '" aria-label="' . esc_attr( $accessible_label ) . '"';
	}
	if ( $style ) {
		echo ' style="' . esc_attr( $style ) . '"';
	}
	echo '>';
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The image helper returns wp_kses-filtered img markup with a strict attribute allowlist.
	echo '<span class="vfh-a__food-art">' . vfh_atlas_photo_html( $dish, $priority, $css_class );
	if ( $is_hot ) {
		// Decorative wisps sit above the hot dish cutout, never over the links.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper constructs only static SVG markup with escaped attributes.
		echo vfh_atlas_steam_markup( 'vfh-a__steam' );
	}
	// Subtle wooden chopsticks: slimmer, softer and more editorial than literal.
	// The grip stays outside the bowl while the tips converge gently toward the noodles.
	$wood_id = wp_unique_id( 'vfh-chop-wood-' );
	echo '<span class="vfh-a__chopsticks" aria-hidden="true">'
		. '<svg class="vfh-a__chopsticks-art" viewBox="0 0 240 160" focusable="false" aria-hidden="true">'
		. '<defs><linearGradient id="' . esc_attr( $wood_id ) . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d7b98d"/><stop offset=".48" stop-color="#bc9260"/><stop offset="1" stop-color="#9d774d"/></linearGradient></defs>'
		. '<path d="M211 24 C215 22.2 219 23.7 220.5 26.1 C221.6 28 220.2 29.6 217.9 31 L77 106.3 C73.8 108 71.8 107.8 71.1 106.9 C70.6 106.1 72.1 104.8 75.1 103.1 Z" fill="url(#' . esc_attr( $wood_id ) . ')" stroke="#7d5a39" stroke-opacity=".18" stroke-width=".42"/>'
		. '<path d="M214 43.2 C218 41.5 222 42.9 223.3 45.1 C224.4 46.9 223.3 48.5 220.8 49.8 L82.8 113.4 C79.6 114.9 77.5 114.6 76.9 113.8 C76.4 113 78 111.8 80.8 110.4 Z" fill="url(#' . esc_attr( $wood_id ) . ')" stroke="#7d5a39" stroke-opacity=".16" stroke-width=".38"/>'
		. '<path d="M209 25.7 L81.5 104.4 M212.2 44.8 L86.8 111.5" stroke="#f2e0c1" stroke-opacity=".18" stroke-width=".55" fill="none" stroke-linecap="round"/>'
		. '</svg></span>';
	if ( ! $published ) {
		echo '<span class="vfh-a__food-soon" aria-hidden="true">' . esc_html( vfh_atlas_home_copy( 'coming_soon' ) ) . '</span>';
	}
	echo '</span>';
	echo '<span class="vfh-a__food-title">' . esc_html( $display_title ) . '</span>';
	if ( '' !== $subtitle && ( false !== strpos( $css_class, 'food--tier-hero' ) || false !== strpos( $css_class, 'food--tier-featured' ) || false !== strpos( $css_class, 'food--feature-0' ) ) ) {
		echo '<span class="vfh-a__food-subtitle" aria-hidden="true">' . esc_html( $subtitle ) . '</span>';
	}
	if ( strpos( $css_class, 'vfh-a__food--thumb' ) === false ) {
		echo '<span class="vfh-a__food-place">' . esc_html( $dish['place'] ) . '</span>';
	}
	echo '</' . esc_html( $tag ) . '>';
}
