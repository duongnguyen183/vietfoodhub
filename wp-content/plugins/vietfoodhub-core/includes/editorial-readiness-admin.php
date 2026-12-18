<?php
/**
 * Gutenberg-compatible editorial readiness metabox.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translate editor hints for Vietnamese posts without changing saved check codes.
 *
 * @param mixed $check Editorial check record.
 */
function vfhc_er_admin_vi( $check ) {
	$map = array(
		'invalid_post'          => array( 'Không tìm thấy Dish/Recipe', 'Mở bài Dish hoặc Recipe đã lưu.' ),
		'save_first'            => array( 'Lưu bản nháp trước', 'Lưu Draft, sau đó tải lại trình biên tập.' ),
		'title'                 => array( 'Tiêu đề', 'Thêm tiêu đề rõ ràng trong trình biên tập WordPress.' ),
		'excerpt'               => array( 'Giới thiệu ngắn', 'Bổ sung tóm tắt ngắn cho danh sách và thẻ món ăn.' ),
		'scf_available'         => array( 'Secure Custom Fields', 'Bật plugin Secure Custom Fields để kiểm tra custom fields.' ),
		'polylang_available'    => array( 'Polylang', 'Bật Polylang để kiểm tra bản dịch VI/EN.' ),
		'language'              => array( 'Ngôn ngữ của bài', 'Chọn đúng tiếng Việt hoặc tiếng Anh trong Polylang.' ),
		'translation_partner'   => array( 'Bài dịch VI/EN', 'Liên kết đúng bài Dish/Recipe cùng loại ở ngôn ngữ còn lại.' ),
		'featured_image'        => array( 'Ảnh đại diện', 'Chọn ảnh Featured Image hợp lệ trong WordPress.' ),
		'hero_alt'              => array( 'Alt text của ảnh đại diện', 'Bổ sung alt text đúng ngôn ngữ trong Media Library.' ),
		'dish_story'            => array( 'Câu chuyện món ăn', 'Viết trong post_content hoặc kiểm tra Cultural Story cũ.' ),
		'story_two_sources'     => array( 'Câu chuyện có hai nguồn', 'Kiểm tra trùng lặp giữa post_content và Cultural Story; không xóa tự động.' ),
		'region'                => array( 'Vùng miền', 'Chọn taxonomy Region phù hợp.' ),
		'region_language'       => array( 'Ngôn ngữ của Region', 'Chọn Region cùng ngôn ngữ với Dish.' ),
		'atlas_mapping'         => array( 'Atlas food key', 'Chọn key hợp lệ từ danh sách Atlas hiện có.' ),
		'story_rows'            => array( 'Ingredient stories', 'Thêm câu chuyện nguyên liệu nếu trang dùng Inside the Dish.' ),
		'story_row_content'     => array( 'Key, tên và nội dung nguyên liệu', 'Sửa các hàng được nêu; stable key phải là ASCII chữ thường và không trùng.' ),
		'story_images'          => array( 'Ảnh nguyên liệu hợp lệ', 'Chọn lại ảnh lỗi rồi lưu và tải lại trang.' ),
		'story_images_missing'  => array( 'Ảnh nguyên liệu đầy đủ', 'Bổ sung ảnh cho các hàng khi trang dùng chuyển đổi nguyên liệu.' ),
		'translated_story_keys' => array( 'Stable keys VI/EN', 'Kiểm tra cùng một tập key ở hai bản dịch; thứ tự có thể khác.' ),
		'story_source_https'    => array( 'Nguồn tham khảo HTTPS', 'Dùng đường dẫn HTTPS đã được xác minh.' ),
		'related_dish'          => array( 'Dish liên kết', 'Chọn bài Dish đã tồn tại trong phần Recipe Basics.' ),
		'related_dish_language' => array( 'Ngôn ngữ Dish liên kết', 'Liên kết Dish cùng ngôn ngữ với Recipe.' ),
		'vfh_prep'              => array( 'Thời gian chuẩn bị', 'Nhập số phút không âm.' ),
		'vfh_cook'              => array( 'Thời gian nấu', 'Nhập số phút không âm.' ),
		'vfh_prep_zero'         => array( 'Thời gian chuẩn bị bằng 0', 'Kiểm tra giá trị 0 có đúng chủ ý không.' ),
		'vfh_cook_zero'         => array( 'Thời gian nấu bằng 0', 'Kiểm tra giá trị 0 có đúng chủ ý không.' ),
		'servings'              => array( 'Số khẩu phần', 'Nhập số nguyên dương.' ),
		'ingredient_rows'       => array( 'Danh sách nguyên liệu', 'Thêm ít nhất một nguyên liệu.' ),
		'ingredient_rows_valid' => array( 'Nội dung từng nguyên liệu', 'Điền tên và định lượng hiển thị cho các hàng còn trống.' ),
		'structured_scaling'    => array( 'Định lượng chuẩn hóa', 'Điền tên và số lượng có cấu trúc cho tất cả các hàng trước khi dùng serving scaling.' ),
		'step_rows'             => array( 'Các bước nấu', 'Thêm ít nhất một bước nấu.' ),
		'step_rows_valid'       => array( 'Mô tả từng bước', 'Điền mô tả cho các bước còn trống.' ),
	);
	return $map[ $check['code'] ] ?? array( $check['label'], $check['fix'] );
}

add_action( 'add_meta_boxes', 'vfhc_er_register_metaboxes' );
/**
 * Register metaboxes for VietFoodHub.
 */
function vfhc_er_register_metaboxes() {
	foreach ( array( 'vfh_dish', 'vfh_recipe' ) as $type ) {
		add_meta_box( 'vfhc-editorial-readiness', __( 'Content Readiness · Nội dung', 'vietfoodhub-core' ), 'vfhc_er_render_metabox', $type, 'normal', 'default' );
	}
}

/**
 * All markup is escaped. No save_post handlers, post forms, Ajax writes, REST mutations or cron.
 *
 * @param mixed $post Post being edited.
 */
function vfhc_er_render_metabox( $post ) {
	if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	$r      = vfhc_get_readiness_report( (int) $post->ID );
	$vi     = 'vi' === $r['language'];
	$titles = array(
		'basics'       => $vi ? 'Nội dung chính' : 'Basic content',
		'translation'  => $vi ? 'Ngôn ngữ và bản dịch' : 'Language & translations',
		'taxonomy'     => $vi ? 'Vùng miền và Atlas' : 'Region & Atlas',
		'media'        => $vi ? 'Hình ảnh' : 'Media',
		'ingredients'  => $vi ? 'Nguyên liệu' : 'Ingredients',
		'recipe'       => $vi ? 'Công thức' : 'Recipe',
		'relationship' => $vi ? 'Liên kết món ăn' : 'Related dish',
		'extras'       => $vi ? 'Thông tin bổ sung' : 'Extra checks',
	);
	$states = array(
		'needs_attention'  => $vi ? 'Cần kiểm tra' : 'Needs attention',
		'in_progress'      => $vi ? 'Đang hoàn thiện' : 'In progress',
		'ready_for_review' => $vi ? 'Sẵn sàng xem xét' : 'Ready for review',
	);
	$counts = $r['counts'];
	echo '<div class="vfhc-readiness" style="max-width:100%;line-height:1.5">';
	echo '<p><strong>' . esc_html( $states[ $r['status'] ] ) . '</strong> · ';
	echo esc_html( sprintf( 'PASS %d · Error %d · Warning %d · Info %d', $counts['pass'], $counts['error'], $counts['warning'], $counts['info'] ) ) . '</p>';
	echo '<p class="description">' . esc_html( $vi ? 'Chỉ kiểm tra dữ liệu đã lưu. Lưu bài rồi tải lại trang để cập nhật kết quả. Không chặn xuất bản.' : 'Based on saved content. Save, then refresh the editor to update results. Never blocks publishing.' ) . '</p>';
	if ( $r['unsaved'] ) {
		echo '<p><strong>' . esc_html( $vi ? 'Hãy lưu bản nháp trước khi kiểm tra.' : 'Save Draft once to check.' ) . '</strong></p></div>';
		return;
	}
	$groups = array();
	foreach ( $r['checks'] as $check ) {
		$groups[ $check['group'] ][] = $check;
	}
	foreach ( $groups as $group => $items ) {
		$issues = 0;
		foreach ( $items as $item ) {
			if ( 'pass' !== $item['severity'] ) {
				++$issues; }
		}
		echo '<details style="border-top:1px solid #ddd;padding:8px 0"' . ( $issues ? ' open' : '' ) . '>';
		echo '<summary style="cursor:pointer"><strong>' . esc_html( $titles[ $group ] ?? ucfirst( $group ) ) . '</strong> <span style="color:#646970">(' . esc_html( (string) $issues ) . ' ' . esc_html( $vi ? 'cần xem lại' : 'to review' ) . ')</span></summary>';
		echo '<ul style="margin:10px 0 6px;padding-left:18px">';
		foreach ( $items as $item ) {
			$symbols   = array(
				'pass'    => '✓',
				'error'   => '✕',
				'warning' => '!',
				'info'    => 'i',
			);
			$colors    = array(
				'pass'    => '#23754b',
				'error'   => '#b32d2e',
				'warning' => '#946200',
				'info'    => '#50575e',
			);
			$level     = $item['severity'];
			$localized = $vi ? vfhc_er_admin_vi( $item ) : array( $item['label'], $item['fix'] );
			echo '<li style="margin-bottom:8px">';
			echo '<span style="color:' . esc_attr( $colors[ $level ] ) . ';font-weight:700">' . esc_html( $symbols[ $level ] ) . ' ' . esc_html( strtoupper( $level ) ) . '</span> — <strong>' . esc_html( $localized[0] ) . '</strong>';
			if ( $item['details'] ) {
				echo '<div class="description">' . esc_html( $item['details'] ) . '</div>';
			}
			if ( 'pass' !== $level ) {
				echo '<div>' . esc_html( $localized[1] ) . '</div>';
			}
			echo '</li>';
		}
		echo '</ul></details>';
	}
	echo '<p class="description">' . esc_html( $vi ? 'Chỉ dẫn biên tập, không xác nhận độ chính xác ẩm thực, pháp lý hay SEO.' : 'Editorial guidance only: does not certify culinary accuracy, legal compliance or SEO.' ) . '</p>';
	echo '</div>';
}
