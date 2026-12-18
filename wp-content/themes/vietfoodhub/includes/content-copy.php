<?php
/**
 * Bilingual UI defaults. Editable in Languages > Translations (Polylang).
 * WordPress titles, excerpts, media and stories are stored on posts/terms, not here.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Get the bilingual defaults for interface labels.
 */
function vfh_ui_copy_dictionary() {
	$words = array(
		'primary_navigation'                => array(
			'vi' => 'Điều hướng chính',
			'en' => 'Primary navigation',
		),
		'pagination'                        => array(
			'vi' => 'Chuyển trang',
			'en' => 'Pagination',
		),
		'footer_credit'                     => array(
			'vi' => 'Dành cho những người yêu ẩm thực Việt.',
			'en' => 'Made for Vietnamese food lovers.',
		),
		'home'                              => array(
			'vi' => 'Trang chủ',
			'en' => 'Home',
		),
		'dishes'                            => array(
			'vi' => 'Món ăn',
			'en' => 'Dishes',
		),
		'recipes'                           => array(
			'vi' => 'Công thức',
			'en' => 'Recipes',
		),
		'explore'                           => array(
			'vi' => 'Khám phá',
			'en' => 'Explore',
		),
		'search'                            => array(
			'vi' => 'Tìm kiếm',
			'en' => 'Search',
		),
		'search_placeholder'                => array(
			'vi' => 'Tìm phở, bánh mì, cơm tấm...',
			'en' => 'Search phở, bánh mì, cơm tấm...',
		),
		'eyebrow'                           => array(
			'vi' => 'HƯƠNG VỊ VIỆT NAM',
			'en' => 'A TASTE OF VIETNAM',
		),
		'see_recipes'                       => array(
			'vi' => 'Xem công thức',
			'en' => 'Explore recipes',
		),
		'discover_dishes'                   => array(
			'vi' => 'Khám phá món Việt',
			'en' => 'Explore Vietnamese dishes',
		),
		'slider_section'                    => array(
			'vi' => 'Câu chuyện ẩm thực nổi bật',
			'en' => 'Featured food stories',
		),
		'slider_story'                      => array(
			'vi' => 'CÂU CHUYỆN ẨM THỰC',
			'en' => 'FOOD STORIES',
		),
		'slider_accent'                     => array(
			'vi' => 'và những câu chuyện.',
			'en' => 'and its stories.',
		),
		'slider_description'                => array(
			'vi' => 'Khám phá hương vị và câu chuyện đằng sau món ăn Việt.',
			'en' => 'Discover the flavors and stories behind this Vietnamese dish.',
		),
		'slider_discover'                   => array(
			'vi' => 'Khám phá món ăn',
			'en' => 'Explore this dish',
		),
		'slider_previous'                   => array(
			'vi' => 'Slide trước',
			'en' => 'Previous slide',
		),
		'slider_next'                       => array(
			'vi' => 'Slide tiếp theo',
			'en' => 'Next slide',
		),
		'slider_navigation'                 => array(
			'vi' => 'Chọn câu chuyện',
			'en' => 'Choose a story',
		),
		'slider_go_to'                      => array(
			'vi' => 'Đến slide',
			'en' => 'Go to slide',
		),
		'slider_play'                       => array(
			'vi' => 'Tiếp tục tự chuyển slide',
			'en' => 'Resume automatic slides',
		),
		'slider_pause'                      => array(
			'vi' => 'Tạm dừng tự chuyển slide',
			'en' => 'Pause automatic slides',
		),
		'slider_motion_disabled'            => array(
			'vi' => 'Tự chuyển slide đã tắt theo cài đặt giảm chuyển động',
			'en' => 'Automatic slides disabled by reduced motion preference',
		),
		'hero_feature'                      => array(
			'vi' => 'HƯƠNG VỊ NỔI BẬT',
			'en' => 'FEATURED FLAVOR',
		),
		'inspiration'                       => array(
			'vi' => 'Một chút cảm hứng',
			'en' => 'A little inspiration',
		),
		'categories_kicker'                 => array(
			'vi' => 'KHÁM PHÁ THEO SỞ THÍCH',
			'en' => 'DISCOVER YOUR CRAVINGS',
		),
		'categories_title'                  => array(
			'vi' => 'Hôm nay ăn',
			'en' => 'What are you',
		),
		'categories_em'                     => array(
			'vi' => 'món gì?',
			'en' => 'craving?',
		),
		'regions_kicker'                    => array(
			'vi' => 'BA MIỀN · MỘT TÌNH YÊU',
			'en' => 'THREE REGIONS · ONE TABLE',
		),
		'regions_title'                     => array(
			'vi' => 'Đi dọc Việt Nam',
			'en' => 'A journey through',
		),
		'regions_em'                        => array(
			'vi' => 'qua từng món ăn.',
			'en' => 'Vietnam.',
		),
		'regions_intro'                     => array(
			'vi' => 'Mỗi miền một phong vị, mỗi món ăn một câu chuyện.',
			'en' => 'Every region has its own flavors and stories worth sharing.',
		),
		'editors_kicker'                    => array(
			'vi' => 'TUYỂN CHỌN TỪ CĂN BẾP',
			'en' => 'FROM THE EDITORS',
		),
		'editors_title'                     => array(
			'vi' => 'Thân quen mà',
			'en' => 'Familiar flavors,',
		),
		'editors_em'                        => array(
			'vi' => 'thật đặc biệt.',
			'en' => 'extraordinary stories.',
		),
		'latest_kicker'                     => array(
			'vi' => 'VÀO BẾP CÙNG NHAU',
			'en' => 'LET’S COOK TOGETHER',
		),
		'latest_title'                      => array(
			'vi' => 'Nấu món Việt,',
			'en' => 'Made for',
		),
		'latest_em'                         => array(
			'vi' => 'thật dễ yêu.',
			'en' => 'your kitchen.',
		),
		'all_recipes'                       => array(
			'vi' => 'Tất cả công thức',
			'en' => 'All recipes',
		),
		'recipe_archive_kicker'             => array(
			'vi' => 'TỪ CĂN BẾP VIỆT',
			'en' => 'FROM THE VIETNAMESE KITCHEN',
		),
		'recipe_archive_title'              => array(
			'vi' => 'Hôm nay mình',
			'en' => 'What shall we',
		),
		'recipe_archive_accent'             => array(
			'vi' => 'nấu gì?',
			'en' => 'cook today?',
		),
		'recipe_archive_intro'              => array(
			'vi' => 'Khám phá những công thức Việt gần gũi, để mỗi bữa ăn đều có chút hương vị quê nhà.',
			'en' => 'Discover comforting Vietnamese recipes and bring a taste of Vietnam into your kitchen.',
		),
		'recipe_archive_feature'            => array(
			'vi' => 'CÔNG THỨC GỢI Ý',
			'en' => 'START WITH THIS RECIPE',
		),
		'recipe_archive_browse_cta'         => array(
			'vi' => 'Khám phá công thức',
			'en' => 'Explore recipes',
		),
		'recipe_archive_browse'             => array(
			'vi' => 'Chọn món để nấu',
			'en' => 'Find something to cook',
		),
		'recipe_archive_browse_intro'       => array(
			'vi' => 'Chọn món bạn muốn nấu tiếp theo.',
			'en' => 'Find something worth making next.',
		),
		'recipe_archive_time'               => array(
			'vi' => 'Tổng thời gian',
			'en' => 'Total time',
		),
		'recipe_archive_view'               => array(
			'vi' => 'Xem công thức',
			'en' => 'View recipe',
		),
		'recipe_archive_search_label'       => array(
			'vi' => 'Tìm công thức',
			'en' => 'Search recipes',
		),
		'recipe_archive_search_placeholder' => array(
			'vi' => 'Tìm phở, bún, bánh…',
			'en' => 'Search pho, noodles, rice…',
		),
		'recipe_archive_search_action'      => array(
			'vi' => 'Tìm món',
			'en' => 'Search',
		),
		'recipe_archive_filter_region'      => array(
			'vi' => 'Vùng miền',
			'en' => 'Region',
		),
		'recipe_archive_all_regions'        => array(
			'vi' => 'Tất cả vùng miền',
			'en' => 'All regions',
		),
		'recipe_archive_north'              => array(
			'vi' => 'Miền Bắc',
			'en' => 'Northern Vietnam',
		),
		'recipe_archive_central'            => array(
			'vi' => 'Miền Trung',
			'en' => 'Central Vietnam',
		),
		'recipe_archive_south'              => array(
			'vi' => 'Miền Nam',
			'en' => 'Southern Vietnam',
		),
		'recipe_archive_clear'              => array(
			'vi' => 'Xóa bộ lọc',
			'en' => 'Clear filters',
		),
		'recipe_archive_results'            => array(
			'vi' => 'công thức',
			'en' => 'recipes',
		),
		'recipe_archive_no_results'         => array(
			'vi' => 'Chưa tìm thấy công thức phù hợp. Thử một tên món hoặc vùng miền khác nhé.',
			'en' => 'No matching recipes yet. Try another dish or region.',
		),
		'recipe_archive_only_feature'       => array(
			'vi' => 'Công thức phù hợp được giới thiệu phía trên.',
			'en' => 'Your matching recipe is featured above.',
		),
		'recipe_archive_previous'           => array(
			'vi' => 'Trang trước',
			'en' => 'Previous',
		),
		'recipe_archive_next'               => array(
			'vi' => 'Trang sau',
			'en' => 'Next',
		),

		'all_dishes'                        => array(
			'vi' => 'Tất cả món ăn',
			'en' => 'All dishes',
		),
		'min'                               => array(
			'vi' => 'phút',
			'en' => 'min',
		),
		'servings'                          => array(
			'vi' => 'khẩu phần',
			'en' => 'servings',
		),
		'ingredients'                       => array(
			'vi' => 'Nguyên liệu',
			'en' => 'Ingredients',
		),
		'steps'                             => array(
			'vi' => 'Các bước thực hiện',
			'en' => 'Instructions',
		),
		'prep'                              => array(
			'vi' => 'Chuẩn bị',
			'en' => 'Prep',
		),
		'cook'                              => array(
			'vi' => 'Nấu',
			'en' => 'Cook',
		),
		'related_recipes'                   => array(
			'vi' => 'Công thức cho món này',
			'en' => 'Recipes for this dish',
		),
		'related_dish'                      => array(
			'vi' => 'Tìm hiểu món ăn',
			'en' => 'Discover the dish',
		),
		'no_results'                        => array(
			'vi' => 'Chưa có bài viết phù hợp. Hãy thử tìm món khác nhé.',
			'en' => 'No matching content yet. Try another search.',
		),
		'empty'                             => array(
			'vi' => 'Đang chuẩn bị những món ăn thật ngon. Hẹn gặp lại bạn!',
			'en' => 'Good food is coming soon. Check back shortly!',
		),
		'skip'                              => array(
			'vi' => 'Đến nội dung',
			'en' => 'Skip to content',
		),
		'menu'                              => array(
			'vi' => 'Menu',
			'en' => 'Menu',
		),
		'lang'                              => array(
			'vi' => 'Ngôn ngữ',
			'en' => 'Language',
		),
		'footer_text'                       => array(
			'vi' => 'Khám phá món ăn Việt theo vùng miền, cùng câu chuyện và công thức nấu ăn.',
			'en' => 'Explore Vietnamese dishes by region, with stories and recipes.',
		),
		'copyright'                         => array(
			'vi' => 'Một hành trình khám phá hương vị Việt.',
			'en' => 'A celebration of Vietnamese food.',
		),
		'return_home'                       => array(
			'vi' => 'Về trang chủ',
			'en' => 'Back home',
		),
		'not_found'                         => array(
			'vi' => 'Không tìm thấy trang này',
			'en' => 'This page cannot be found',
		),
		'region'                            => array(
			'vi' => 'Vùng miền',
			'en' => 'Region',
		),
		'story_heading'                     => array(
			'vi' => 'Câu chuyện món ăn',
			'en' => 'The story behind the dish',
		),
		'cooking_tips'                      => array(
			'vi' => 'Mẹo nấu ăn',
			'en' => 'Cooking tips',
		),
		'ingredient_substitutes'            => array(
			'vi' => 'Nguyên liệu thay thế',
			'en' => 'Ingredient substitutes',
		),
		'scroll'                            => array(
			'vi' => 'CUỘN ĐỂ KHÁM PHÁ',
			'en' => 'SCROLL TO DISCOVER',
		),
		'hero_stamp_country'                => array(
			'vi' => 'VIỆT NAM',
			'en' => 'VIET NAM',
		),
		'hero_stamp_line'                   => array(
			'vi' => '• YÊU THƯƠNG •',
			'en' => '• MADE WITH LOVE •',
		),
		'story_image_alt'                   => array(
			'vi' => 'Hương vị bữa cơm Việt',
			'en' => 'The flavors of a Vietnamese family meal',
		),
		'recipe_detail'                     => array(
			'vi' => 'Xem chi tiết',
			'en' => 'View recipe',
		),
	);
	return $words;
}

/** Default homepage prose, overridden by translated SCF Page fields. */
function vfh_editorial_dictionary() {
	return array(
		'hero_top'     => array(
			'vi' => 'Món Việt,',
			'en' => 'Vietnamese food,',
		),
		'hero_italic'  => array(
			'vi' => 'muôn hương vị.',
			'en' => 'beautifully told.',
		),
		'hero_intro'   => array(
			'vi' => 'Từ tô phở nghi ngút khói đến bữa cơm nhà thân quen. Khám phá công thức và những câu chuyện làm nên ẩm thực Việt.',
			'en' => 'From a fragrant bowl of phở to comforting home-cooked meals. Explore the recipes, people and stories behind Vietnamese cuisine.',
		),
		'story_kicker' => array(
			'vi' => 'KHÔNG CHỈ LÀ CÔNG THỨC',
			'en' => 'MORE THAN A RECIPE',
		),
		'story_title'  => array(
			'vi' => 'Món ăn lưu giữ',
			'en' => 'Food remembers',
		),
		'story_em'     => array(
			'vi' => 'ký ức.',
			'en' => 'our stories.',
		),
		'story_text'   => array(
			'vi' => 'Một chút nước mắm, mùi hành phi thơm, một bữa cơm đợi người thân về nhà. Những điều bình dị làm nên hương vị Việt.',
			'en' => 'The scent of toasted shallots, a spoonful of fish sauce, a meal shared at home. The everyday details that make Vietnamese food unforgettable.',
		),
	);
}

/** Backward-compatible unified resolver, including existing Polylang string keys. */
function vfh_copy_dictionary() {
	return array_merge( vfh_ui_copy_dictionary(), vfh_editorial_dictionary() );
}

/**
 * R8: visual primary/subtitle within ONE semantic heading; never change post_title.
 *
 * @param string $title Post title.
 */
function vfh_detail_title_parts( $title ) {
	$title = trim( (string) $title );
	$parts = preg_split( '/\s+[—–]\s+/u', $title, 2 );
	if ( is_array( $parts ) && count( $parts ) === 2 && '' !== trim( $parts[0] ) && '' !== trim( $parts[1] ) ) {
		return array( trim( $parts[0] ), trim( $parts[1] ) );
	}
	return array( $title, '' );
}
