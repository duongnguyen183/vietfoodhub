<?php
/**
 * Recipe UI helpers. No content is inserted or changed in WordPress.
 * Compatible with SCF repeater data from VietFoodHub Core 0.1.6.x.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get a localized Recipe interface label.
 *
 * @param string $key Interface label key.
 */
function vfh_recipe_ui( $key ) {
	$strings = array(
		'vi' => array(
			'eyebrow'             => 'VÀO BẾP CÙNG VIETFOODHUB',
			'back_to_dish'        => 'Về câu chuyện món ăn',
			'back_to_recipes'     => 'Xem tất cả công thức',
			'intro_heading'       => 'Vào bếp thật dễ dàng.',
			'ingredients'         => 'Nguyên liệu',
			'method'              => 'Các bước thực hiện',
			'prep'                => 'Sơ chế',
			'cook'                => 'Nấu',
			'total'               => 'Tổng',
			'servings'            => 'Khẩu phần',
			'minutes'             => 'phút',
			'view_ingredients'    => 'Xem nguyên liệu',
			'start_cooking'       => 'Bắt đầu nấu',
			'exit_cooking'        => 'Thoát chế độ nấu',
			'prepared'            => 'Đã chuẩn bị',
			'serving_hint'        => 'Điều chỉnh khẩu phần',
			'decrease_servings'   => 'Giảm khẩu phần',
			'increase_servings'   => 'Tăng khẩu phần',
			'legacy_hint'         => 'Định lượng nguyên liệu dành cho số khẩu phần ghi ở trên.',
			'missing_ingredients' => 'Nguyên liệu đang được biên tập.',
			'missing_steps'       => 'Các bước nấu đang được biên tập.',
			'notes'               => 'Ghi chú từ gian bếp',
			'substitutions'       => 'Thay thế nguyên liệu',
			'the_story'           => 'Câu chuyện phía sau món ăn',
			'the_story_desc'      => 'Khám phá văn hóa và vùng miền của món ăn này.',
			'step'                => 'BƯỚC',
			'of'                  => 'TRÊN',
			'previous'            => 'Trước',
			'next'                => 'Tiếp',
			'finish'              => 'Hoàn tất',
			'close'               => 'Đóng chế độ nấu',
			'cooking_mode'        => 'CHẾ ĐỘ NẤU',
			'return_to_recipe'    => 'Quay lại công thức',
		),
		'en' => array(
			'eyebrow'             => 'THE VIETFOODHUB KITCHEN',
			'back_to_dish'        => 'Back to the dish story',
			'back_to_recipes'     => 'Explore all recipes',
			'intro_heading'       => 'Cook with confidence.',
			'ingredients'         => 'Ingredients',
			'method'              => 'The method',
			'prep'                => 'Prep',
			'cook'                => 'Cook',
			'total'               => 'Total',
			'servings'            => 'Servings',
			'minutes'             => 'min',
			'view_ingredients'    => 'See ingredients',
			'start_cooking'       => 'Start cooking',
			'exit_cooking'        => 'Exit cooking mode',
			'prepared'            => 'Prepared',
			'serving_hint'        => 'Adjust servings',
			'decrease_servings'   => 'Decrease servings',
			'increase_servings'   => 'Increase servings',
			'legacy_hint'         => 'Ingredient amounts are for the servings shown above.',
			'missing_ingredients' => 'Ingredients are being edited.',
			'missing_steps'       => 'Cooking steps are being edited.',
			'notes'               => 'Notes from the kitchen',
			'substitutions'       => 'Ingredient substitutions',
			'the_story'           => 'The story behind the dish',
			'the_story_desc'      => 'Discover the culinary culture and origin of this dish.',
			'step'                => 'STEP',
			'of'                  => 'OF',
			'previous'            => 'Previous',
			'next'                => 'Next',
			'finish'              => 'Finish',
			'close'               => 'Close cooking mode',
			'cooking_mode'        => 'COOKING MODE',
			'return_to_recipe'    => 'Return to recipe',
		),
	);
	// Guard language in case another locale is installed later.
	$language = 'en' === vfh_lang() ? 'en' : 'vi';
	return isset( $strings[ $language ][ $key ] ) ? $strings[ $language ][ $key ] : $key;
}

/**
 * Human-friendly, localized duration. Keep stored SCF minutes unchanged.
 *
 * @param mixed $minutes Stored duration in minutes.
 */
function vfh_recipe_duration( $minutes ) {
	$minutes = absint( $minutes );
	$hours   = intdiv( $minutes, 60 );
	$rest    = $minutes % 60;
	$is_en   = 'en' === vfh_lang();
	$parts   = array();

	if ( $hours ) {
		$parts[] = $hours . ( $is_en ? ' hr' : ' giờ' );
	}
	if ( $rest || ! $hours ) {
		$parts[] = $rest . ( $is_en ? ' min' : ' phút' );
	}
	return implode( ' ', $parts );
}

/**
 * Prefer the Core read model; load the old SCF normalization only when needed.
 *
 * @param int $post_id Post ID.
 */
function vfh_recipe_ingredient_records( $post_id ) {
	if ( function_exists( 'vfhc_read_api_recipe_ingredient_records' ) ) {
		return vfhc_read_api_recipe_ingredient_records( $post_id );
	}
	// The compatibility implementation is not loaded on current VietFoodHub Core.
	require_once __DIR__ . '/compat/legacy-recipe-ingredients.php';
	return vfh_recipe_legacy_ingredient_records( $post_id );
}

/**
 * Check whether ingredient quantities can be scaled.
 *
 * @param array $rows Normalized ingredient records.
 * @param mixed $servings Original serving count.
 */
function vfh_recipe_can_scale( $rows, $servings ) {
	if ( $servings < 1 || empty( $rows ) ) {
		return false;
	}
	$has_scalable = false;
	foreach ( $rows as $row ) {
		if ( empty( $row['structured'] ) ) {
			return false;
		}
		$has_scalable = $has_scalable || ! empty( $row['scalable'] );
	}
	return $has_scalable;
}

/**
 * R8: return only editorial content that is not an exact duplicate of the excerpt.
 *
 * @param int   $post_id Post ID.
 * @param mixed $excerpt Existing Recipe excerpt.
 */
function vfh_recipe_unique_editorial_content( $post_id, $excerpt ) {
	$raw = (string) get_post_field( 'post_content', $post_id );
	if ( '' === trim( $raw ) ) {
		return '';
	}
	$html = apply_filters( 'the_content', $raw );
	if ( ! is_string( $html ) || '' === trim( wp_strip_all_tags( $html ) ) ) {
		return '';
	}
	$normalize = static function ( $value ) {
		$plain = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $plain ) );
	};
	$excerpt   = $normalize( $excerpt );
	if ( '' === $excerpt ) {
		return $html;
	}
	if ( $normalize( $html ) === $excerpt ) {
		return '';
	}
	if ( preg_match( '/^\s*(<p\b[^>]*>.*?<\/p>)/is', $html, $matches ) && $normalize( $matches[1] ) === $excerpt ) {
		$html = substr( $html, strlen( $matches[0] ) );
		if ( '' === $normalize( $html ) ) {
			return '';
		}
	}
	return $html;
}
