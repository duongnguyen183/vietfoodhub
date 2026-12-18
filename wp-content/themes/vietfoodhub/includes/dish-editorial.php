<?php
/**
 * Dish detail presentation using existing WordPress content.
 * Uses existing WordPress, Secure Custom Fields, and Polylang data; no writes.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Short localized interface labels; never copied into post content.
 *
 * @param string $key Interface label key.
 */
function vfh_dish_copy( $key ) {
	$copy = array(
		'en' => array(
			'eyebrow'            => 'Inside the Dish',
			'story'              => 'The story',
			'inside'             => 'Ingredients',
			'ingredients'        => 'Key ingredients',
			'variations'         => 'Across Vietnam',
			'recipe'             => 'Into the kitchen',
			'read_story'         => 'Discover its story',
			'find_recipe'        => 'Find the recipe',
			'go_recipe'          => 'View recipe',
			'no_recipe'          => 'A verified recipe for this dish has not been published yet.',
			'north'              => 'The northern bowl',
			'south'              => 'The southern table',
			'region_range'       => 'NORTH ↔ SOUTH',
			'north_ordinal'      => '01 / NORTH',
			'south_ordinal'      => '02 / SOUTH',
			'northern_desc'      => 'Often associated with a clear, delicately balanced broth and relatively restrained garnishes.',
			'southern_desc'      => 'Frequently served with fresh herbs, bean sprouts and sauces, inviting diners to personalize the bowl.',
			'variation_note'     => 'These are broad tendencies, not rules for every cook or restaurant.',
			'story_head'         => 'The story',
			'story_accent'       => 'behind the dish.',
			'pho_story_head'     => 'A morning',
			'pho_story_accent'   => 'in Hanoi.',
			'inside_head'        => 'Key',
			'inside_accent'      => 'ingredients.',
			'inside_lead'        => 'Ingredients and traditions that shape this dish.',
			'regions_head'       => 'Different places.',
			'regions_accent'     => 'A shared bowl.',
			'regions_intro'      => 'Across Vietnam, phở takes on different expressions while its essential character remains familiar.',
			'kitchen_head'       => 'Cook this dish at home',
			'kitchen_accent'     => '',
			'kitchen_intro'      => 'Continue from cultural storytelling to a published cooking guide.',
			'source'             => 'Cultural source',
			'related_head'       => 'More from this region.',
			'related_sub'        => 'Keep exploring',
			'all_dishes'         => 'Explore all dishes',
			'scroll'             => 'Scroll to discover',
			'ingredient_default' => 'Choose an ingredient to learn more.',
			'dish_name'          => 'Vietnamese dish',
			'region'             => 'Vietnam',
			'more_recipes'       => 'Related recipes',
		),
		'vi' => array(
			'eyebrow'            => 'Khám phá món ăn',
			'story'              => 'Câu chuyện',
			'inside'             => 'Thành phần món ăn',
			'ingredients'        => 'Nguyên liệu chính',
			'variations'         => 'Khắp Việt Nam',
			'recipe'             => 'Vào bếp',
			'read_story'         => 'Đọc câu chuyện',
			'find_recipe'        => 'Xem công thức',
			'go_recipe'          => 'Xem công thức',
			'no_recipe'          => 'Món ăn này chưa có công thức đã được xuất bản.',
			'north'              => 'Tô phở miền Bắc',
			'south'              => 'Phở miền Nam',
			'region_range'       => 'BẮC ↔ NAM',
			'north_ordinal'      => '01 / BẮC',
			'south_ordinal'      => '02 / NAM',
			'northern_desc'      => 'Phở Bắc thường gắn với nước dùng trong, vị cân bằng và cách thêm rau gia vị tương đối tiết chế.',
			'southern_desc'      => 'Phở Nam thường dùng cùng nhiều loại rau thơm, giá và nước chấm để người ăn tự điều chỉnh.',
			'variation_note'     => 'Đây là nét phổ biến, không phải quy tắc áp dụng cho mọi hàng phở.',
			'story_head'         => 'Câu chuyện',
			'story_accent'       => 'đằng sau món ăn.',
			'pho_story_head'     => 'Một buổi sáng',
			'pho_story_accent'   => 'ở Hà Nội.',
			'inside_head'        => 'Nguyên liệu',
			'inside_accent'      => 'đặc trưng.',
			'inside_lead'        => 'Khám phá những nguyên liệu và phong tục tạo nên hương vị.',
			'regions_head'       => 'Nhiều miền đất.',
			'regions_accent'     => 'Cùng một tô phở.',
			'regions_intro'      => 'Khắp Việt Nam, phở có nhiều cách thưởng thức mà vẫn giữ những nét đặc trưng quen thuộc.',
			'kitchen_head'       => 'Thử nấu món này',
			'kitchen_accent'     => '',
			'kitchen_intro'      => 'Từ câu chuyện văn hóa đến công thức đã xuất bản.',
			'source'             => 'Nguồn tham khảo',
			'related_head'       => 'Khám phá thêm món cùng miền.',
			'related_sub'        => 'Tiếp tục khám phá',
			'all_dishes'         => 'Xem tất cả món',
			'scroll'             => 'Cuộn để khám phá',
			'ingredient_default' => 'Chọn nguyên liệu để xem câu chuyện.',
			'dish_name'          => 'Món Việt Nam',
			'region'             => 'Việt Nam',
			'more_recipes'       => 'Công thức liên quan',
		),
	);
	$lang = vfh_lang();
	return $copy[ $lang ][ $key ] ?? $key;
}

/**
 * Resolve a Dish breadcrumb Region from its assigned term and Polylang mapping.
 * Ambiguous or unverified relationships remain non-links; never write terms.
 *
 * @param int   $dish_id      Current Dish ID.
 * @param mixed $region_terms Already-read Region terms for this Dish.
 * @return array Breadcrumb label and URL (empty URL means plain text).
 */
function vfh_dish_breadcrumb_region( $dish_id, $region_terms ) {
	$fallback = array(
		'label' => vfh_dish_copy( 'region' ),
		'url'   => '',
	);
	if ( ! is_array( $region_terms ) || 1 !== count( $region_terms ) ) {
		return $fallback;
	}

	$term = reset( $region_terms );
	if ( ! $term instanceof WP_Term || 'vfh_region' !== $term->taxonomy || ! $term->term_id ) {
		return $fallback;
	}

	// Without language APIs, preserve the assigned label but do not guess a URL.
	if ( ! function_exists( 'pll_get_post_language' ) || ! function_exists( 'pll_get_term_language' ) ) {
		$fallback['label'] = $term->name;
		return $fallback;
	}

	$dish_lang = pll_get_post_language( $dish_id, 'slug' );
	$term_lang = pll_get_term_language( $term->term_id, 'slug' );
	if ( ! in_array( $dish_lang, array( 'vi', 'en' ), true ) || vfh_lang() !== $dish_lang || ! in_array( $term_lang, array( 'vi', 'en' ), true ) ) {
		return $fallback;
	}

	if ( $term_lang !== $dish_lang ) {
		if ( ! function_exists( 'pll_get_term' ) ) {
			return $fallback;
		}
		$translated_id = absint( pll_get_term( $term->term_id, $dish_lang ) );
		if ( ! $translated_id || absint( pll_get_term( $translated_id, $term_lang ) ) !== (int) $term->term_id ) {
			return $fallback;
		}
		$term = get_term( $translated_id, 'vfh_region' );
		if ( ! $term instanceof WP_Term || 'vfh_region' !== $term->taxonomy || pll_get_term_language( $term->term_id, 'slug' ) !== $dish_lang ) {
			return $fallback;
		}
	}

	$fallback['label'] = $term->name;
	$url               = get_term_link( $term );
	if ( ! is_wp_error( $url ) && is_string( $url ) ) {
		$fallback['url'] = esc_url_raw( $url, array( 'http', 'https' ) );
	}
	return $fallback;
}

/**
 * Dish-specific editorial variation is never inferred from the image filename.
 *
 * @param int $id Dish post ID.
 */
function vfh_dish_is_pho( $id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Retain the legacy Dish-ID helper signature for callers; the editorial variation is disabled.
	return false; }

/**
 * Optional editorial place label. Not interpreted as verified map coordinates.
 *
 * @param int $id Dish post ID.
 */
function vfh_dish_atlas_place( $id ) {
	$place = vfh_field( 'vfh_dish_place', $id );
	return is_string( $place ) ? trim( $place ) : '';
}

/**
 * Featured Image is the editorial source, Atlas Artwork a safe fallback.
 *
 * @param int    $id Dish post ID.
 * @param string $css_class CSS class for the generated markup.
 * @param bool   $eager Whether the image should load eagerly.
 */
function vfh_dish_image_html( $id, $css_class = '', $eager = false ) {
	$id = absint( $id );
	if ( 'vfh-dishes-card__img' === $css_class ) {
		$sizes = '(max-width:350px) 86vw, (max-width:760px) 44vw, (max-width:1050px) 30vw, (max-width:1296px) 23vw, 290px';
	} elseif ( 'vfh-dishes-hero__img' === $css_class ) {
		$sizes = '(max-width:760px) 56vw, (max-width:1296px) 31vw, 375px';
	} elseif ( 'related-dish-photo' === $css_class ) {
		$sizes = '(max-width:390px) 95px, (max-width:760px) 125px, (max-width:900px) 110px, 142px';
	} elseif ( 'vfh-recipe__story-photo' === $css_class ) {
		$sizes = '(max-width:760px) min(84vw, 420px), (max-width:1100px) 32vw, 340px';
	} elseif ( 'hero-bowl' === $css_class ) {
		$sizes = '(max-width:760px) min(94vw, 450px), (max-width:1296px) 50vw, 615px';
	} else {
		$sizes = '(max-width:760px) 90vw, (max-width:1200px) 47vw, 600px';
	}
	$attrs = array(
		'class'    => $css_class,
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
		'alt'      => vfh_dish_local_name( $id ),
		'sizes'    => $sizes,
	);
	if ( $eager ) {
		$attrs['fetchpriority'] = 'high';
	}
	$resolved = function_exists( 'vfh_media_resolve' ) ? vfh_media_resolve( $id ) : array( 'id' => 0 );
	if ( ! empty( $resolved['id'] ) ) {
		$html = wp_get_attachment_image( (int) $resolved['id'], 'large', false, $attrs );
		if ( $html ) {
			return $html;
		}
	}
	if ( 'vfh-dishes-hero__img' === $css_class && $eager ) {
		return '<img class="' . esc_attr( $css_class ) . '" src="' . esc_url( get_theme_file_uri( 'assets/images/fallback.svg' ) ) . '" width="800" height="600" loading="eager" fetchpriority="high" alt="' . esc_attr( $attrs['alt'] ) . '">';
	}
	return '<img class="' . esc_attr( $css_class ) . '" src="' . esc_url( get_theme_file_uri( 'assets/images/fallback.svg' ) ) . '" width="800" height="600" loading="lazy" alt="' . esc_attr( $attrs['alt'] ) . '">';
}
/**
 * Get the local Vietnamese name of a Dish.
 *
 * @param int $id Dish post ID.
 */
function vfh_dish_local_name( $id ) {
	$local = vfh_field( 'vfh_local_name', $id );
	return is_string( $local ) && '' !== trim( $local ) ? trim( $local ) : get_the_title( $id );
}
/**
 * Only curated ingredient entries; do not publish the old demo preview copy silently.
 *
 * @param int $id Dish post ID.
 */
function vfh_dish_ingredient_entries( $id ) {
	$raw = vfh_field( 'vfh_ingredient_stories', $id );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$items = array();
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$name = trim( (string) ( $row['vfh_ingredient_label'] ?? '' ) );
		$note = trim( (string) ( $row['vfh_ingredient_note'] ?? '' ) );
		$key  = trim( (string) ( $row['vfh_ingredient_key'] ?? '' ) );
		if ( ! $name || ! $note || ! preg_match( '/^[a-z0-9_]{2,40}$/', $key ) ) {
			continue;
		}
		$image = $row['vfh_ingredient_image'] ?? 0;
		if ( $image instanceof WP_Post ) {
			$image = $image->ID;
		}
		if ( is_array( $image ) ) {
			$image = $image['ID'] ?? 0;
		}
		$image = is_scalar( $image ) ? absint( $image ) : 0;
		// Avoid broken image URLs and never trust an arbitrary post ID as an attachment.
		if ( $image && ( ! wp_attachment_is_image( $image ) || ! wp_get_attachment_image_src( $image, 'large' ) ) ) {
			$image = 0;
		}
		$items[] = array(
			'label'    => $name,
			'note'     => $note,
			'key'      => $key,
			'image_id' => $image,
		);
		if ( count( $items ) >= 8 ) {
			break;
		}
	}
	return $items;
}
/**
 * Responsive SCF ingredient image; callers render a textual state when no valid image exists.
 *
 * @param int   $dish_id Dish post ID.
 * @param mixed $ingredient Resolved ingredient row.
 */
function vfh_dish_ingredient_image_html( $dish_id, $ingredient ) {
	$image_id = absint( $ingredient['image_id'] ?? 0 );
	if ( $image_id && wp_attachment_is_image( $image_id ) && wp_get_attachment_image_src( $image_id, 'large' ) ) {
		return wp_get_attachment_image(
			$image_id,
			'large',
			false,
			array(
				'class'    => 'anatomy-photo anatomy-ingredient-cutout',
				'loading'  => 'lazy',
				'decoding' => 'async',
				'sizes'    => '(max-width:760px) 86vw, (max-width:1200px) 46vw, 540px',
				// Always follow the current post language, even when attachments are shared.
				'alt'      => (string) ( $ingredient['label'] ?? '' ),
			)
		);
	}
	return vfh_dish_image_html( $dish_id, 'anatomy-photo anatomy-dish-fallback' );
}

/**
 * Language-safe published Recipe objects.
 *
 * @param int $id Dish post ID.
 */
function vfh_dish_published_recipes( $id ) {
	if ( function_exists( 'vfhc_read_api_dish_recipes' ) ) {
		return vfhc_read_api_dish_recipes( $id, 12 );
	}

	$posts = get_posts(
		array_merge(
			array(
				'post_type'        => 'vfh_recipe',
				'post_status'      => 'publish',
				'posts_per_page'   => 12,
				'suppress_filters' => false,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Fallback lookup of up to 12 published Recipes by the stored Dish relation.
					array(
						'key'     => 'vfh_related_dish',
						'value'   => (int) $id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			),
			vfh_lang_args()
		)
	);
	$out   = array();
	foreach ( $posts as $recipe ) {
		if ( 'publish' !== get_post_status( $recipe->ID ) || (int) vfh_dish_id( $recipe->ID ) !== (int) $id ) {
			continue;
		}
		if ( function_exists( 'pll_get_post_language' ) ) {
			$a = pll_get_post_language( $recipe->ID, 'slug' );
			$b = pll_get_post_language( $id, 'slug' );
			if ( $a && ( ! $b || $a !== $b ) ) {
				continue;
			}
		}
		$out[] = $recipe;
	}
	return $out;
}
/**
 * Find up to four published, same-language Dishes in the current geographic region.
 *
 * @param int $id Dish post ID.
 */
function vfh_dish_related_posts( $id ) {
	$terms = get_the_terms( $id, 'vfh_region' );
	if ( ! is_array( $terms ) || ! $terms ) {
		return array();
	}
	$posts  = get_posts(
		array_merge(
			array(
				'post_type'        => 'vfh_dish',
				'post_status'      => 'publish',
				'posts_per_page'   => 12,
				'post__not_in'     => array( (int) $id ),
				'suppress_filters' => false,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded related-Dish lookup requires the existing region taxonomy.
					array(
						'taxonomy' => 'vfh_region',
						'field'    => 'term_id',
						'terms'    => array( (int) $terms[0]->term_id ),
					),
				),
			),
			vfh_lang_args()
		)
	);
	$result = array();
	foreach ( $posts as $post ) {
		if ( function_exists( 'pll_get_post_language' ) ) {
			$lang = pll_get_post_language( $post->ID, 'slug' );
			if ( $lang && vfh_lang() !== $lang ) {
				continue;
			}
		}
		$result[] = $post;
		if ( count( $result ) >= 4 ) {
			break;
		}
	}
	return $result;
}
