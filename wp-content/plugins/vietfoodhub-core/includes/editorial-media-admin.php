<?php
/**
 * WordPress media overview metabox.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', 'vfhc_mo_register_metaboxes', 22 );
/**
 * Register metaboxes for VietFoodHub.
 */
function vfhc_mo_register_metaboxes() {
	foreach ( array( 'vfh_dish', 'vfh_recipe' ) as $type ) {
		add_meta_box(
			'vfhc-media-overview',
			__( 'VietFoodHub — Media Overview · Hình ảnh', 'vietfoodhub-core' ),
			'vfhc_mo_render_metabox',
			$type,
			'normal',
			'high'
		);
	}
}

/**
 * Choose the localized media overview text.
 *
 * @param mixed $vi Whether to use Vietnamese labels.
 * @param mixed $english English display text.
 * @param mixed $vietnamese Vietnamese display text.
 */
function vfhc_mo_admin_i18n( $vi, $english, $vietnamese ) {
	return $vi ? $vietnamese : $english;
}
/**
 * Get a localized media status label.
 *
 * @param string $status Review or media status key.
 * @param mixed  $vi Whether to use Vietnamese labels.
 */
function vfhc_mo_status_label( $status, $vi ) {
	switch ( $status ) {
		case 'pass':
			return $vi ? 'Hợp lệ' : 'Valid';
		case 'warning':
			return $vi ? 'Cần xem lại' : 'Review';
		case 'error':
			return $vi ? 'Lỗi' : 'Error';
		default:
			return $vi ? 'Chưa có ảnh' : 'No image';
	}
}

/**
 * Output an attachment, with a decorative thumbnail and clearly labelled statuses.
 *
 * @param mixed $record Normalized media record.
 * @param mixed $vi Whether to use Vietnamese labels.
 * @param mixed $label Display label.
 * @param mixed $show_raw Whether to show raw field data.
 */
function vfhc_mo_render_image( $record, $vi, $label, $show_raw = false ) {
	if ( ! is_array( $record ) ) {
		return;
	}
	$status = $record['status'];
	$color  = 'error' === $status ? '#b32d2e' : ( 'warning' === $status || 'missing' === $status ? '#946200' : '#23754b' );
	echo '<div class="vfhc-mo-image" style="display:flex;align-items:flex-start;gap:12px;margin:8px 0 12px">';
	if ( ! empty( $record['preview'] ) ) {
		echo '<img alt="" loading="lazy" src="' . esc_url( $record['preview'] ) . '" style="width:76px;height:76px;object-fit:contain;border:1px solid #ddd;border-radius:6px;background:#f6f7f7" />';
	} else {
		echo '<div aria-hidden="true" style="width:76px;height:76px;flex:0 0 76px;border:1px dashed #a7aaad;border-radius:6px;background:#f6f7f7;display:flex;align-items:center;justify-content:center">—</div>';
	}
	echo '<div style="min-width:0;flex:1">';
	echo '<strong>' . esc_html( $label ) . '</strong> — <span style="font-weight:600;color:' . esc_attr( $color ) . '">' . esc_html( vfhc_mo_status_label( $status, $vi ) ) . '</span>';
	if ( ! empty( $record['id'] ) ) {
		echo '<div class="description">#' . esc_html( (string) $record['id'] );
		if ( $record['dimensions'] ) {
			echo ' · ' . esc_html( $record['dimensions'] );
		}
		if ( $record['mime'] ) {
			echo ' · ' . esc_html( $record['mime'] );
		}
		echo '</div>';
	}
	if ( $show_raw ) {
		echo '<div class="description">SCF raw: ' . esc_html( (string) $record['raw_id'] ) . ' · get_field(): ' . esc_html( (string) $record['scf_id'] ) . '</div>';
	}
	if ( ! empty( $record['id'] ) && ! empty( $record['mime'] ) ) {
			echo '<div class="description">' . esc_html( $vi ? 'Alt text' : 'Alt text' ) . ': ';
		if ( ! empty( $record['alt_missing'] ) ) {
			echo '<span style="color:#946200">' . esc_html( $vi ? 'Chưa nhập' : 'Missing' ) . '</span>';
		} else {
			echo esc_html( $record['alt'] );
		}
			echo '</div>';
	}
	foreach ( (array) $record['notes'] as $note ) {
		echo '<div class="description" style="color:#8a5225">' . esc_html( $note ) . '</div>';
	}
	if ( ! empty( $record['edit_url'] ) ) {
		echo '<a href="' . esc_url( $record['edit_url'] ) . '">' . esc_html( $vi ? 'Mở ảnh trong Media Library' : 'Edit attachment in Media Library' ) . '</a>';
	}
	echo '</div></div>';
}

/**
 * Render an editor link when the post is accessible.
 *
 * @param int   $post_id Post ID.
 * @param mixed $label Display label.
 */
function vfhc_mo_link( $post_id, $label ) {
	if ( $post_id && current_user_can( 'edit_post', $post_id ) ) {
		$url = get_edit_post_link( $post_id, 'raw' );
		if ( $url ) {
			echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
			return;
		}
	}
	echo esc_html( $label );
}

/**
 * Never renders inputs, forms, buttons that alter data or nonce-guarded writes.
 *
 * @param mixed $post Post being edited.
 */
function vfhc_mo_render_metabox( $post ) {
	if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	$r = vfhc_get_media_report( (int) $post->ID );
	if ( empty( $r['valid'] ) ) {
		return;
	}
	$vi = 'vi' === $r['lang'];
	echo '<div class="vfhc-mo" style="max-width:900px;line-height:1.5">';
	echo '<p class="description">' . esc_html( $vi ? 'Chỉ đọc dữ liệu đã lưu. Sau khi chọn ảnh trong Featured Image hoặc SCF, hãy Lưu và tải lại trang để kiểm tra lại. Panel này không thay đổi ảnh.' : 'Saved content only. After editing Featured Image or SCF fields, Save and reload this page. This panel never changes media.' ) . '</p>';
	if ( $r['unsaved'] ) {
		echo '<p><strong>' . esc_html( $vi ? 'Lưu bản nháp trước để xem Media Overview.' : 'Save Draft once to inspect media.' ) . '</strong></p></div>';
		return;
	}
	echo '<h3 style="margin:12px 0 8px">' . esc_html( $vi ? 'Ảnh chính / Featured Image' : 'Featured Image' ) . '</h3>';
	vfhc_mo_render_image( $r['hero'], $vi, 'vfh_dish' === $r['type'] ? ( $vi ? 'Dish Hero' : 'Dish Hero' ) : ( $vi ? 'Recipe Hero' : 'Recipe Hero' ) );
	echo '<p class="description">' . esc_html( $vi ? 'Để thay ảnh, dùng panel Featured Image gốc của WordPress.' : 'Use the native WordPress Featured Image control to choose or replace this photo.' ) . '</p>';

	if ( 'vfh_dish' === $r['type'] ) {
		echo '<details open style="border-top:1px solid #ddd;padding:10px 0"><summary style="cursor:pointer"><strong>' . esc_html( $vi ? 'Ảnh nguyên liệu · Inside the Dish' : 'Ingredient images · Inside the Dish' ) . '</strong> (' . esc_html( (string) count( $r['ingredients'] ) ) . ')</summary>';
		if ( ! $r['ingredients'] ) {
			echo '<p class="description">' . esc_html( $vi ? 'Chưa có ingredient stories; có thể là Draft chưa hoàn thiện.' : 'No ingredient stories yet; an incomplete Draft may be intentional.' ) . '</p>';
		}
		foreach ( $r['ingredients'] as $ingredient ) {
			$label = sprintf( '%02d · %s — %s', $ingredient['index'] + 1, $ingredient['key'] ? $ingredient['key'] : '(missing key)', $ingredient['label'] );
			vfhc_mo_render_image( $ingredient['media'], $vi, $label, true );
		}
		echo '<p><a href="#acf-group_vfh_v2_dish">' . esc_html( $vi ? 'Đến phần chỉnh Ingredient Stories (SCF)' : 'Go to Ingredient Stories (SCF)' ) . '</a></p>';
		echo '</details>';
		if ( is_array( $r['atlas'] ) ) {
			$a = $r['atlas'];
			echo '<details style="border-top:1px solid #ddd;padding:10px 0"><summary style="cursor:pointer"><strong>Atlas artwork</strong></summary>';
			if ( 'media_override' === $a['mode'] ) {
				vfhc_mo_render_image( $a['override'], false, 'Media Library artwork', true );
			} else {
				echo '<p class="description">No Atlas artwork is selected. Choose a transparent PNG/WebP in the Dish Editor.</p>';
			}
			echo '<p><a href="#acf-group_vfh_dish">Go to Dish Editor</a></p>';
			echo '</details>';
		}
	}
	if ( ! empty( $r['related'] ) ) {
		$related = $r['related'];
		echo '<details open style="border-top:1px solid #ddd;padding:10px 0"><summary style="cursor:pointer"><strong>' . esc_html( $vi ? 'Bài Dish/Recipe liên quan' : 'Related Dish / Recipe' ) . '</strong></summary>';
		if ( 'vfh_recipe' === $r['type'] && ( empty( $related['valid'] ) || ! empty( $related['mismatch'] ) ) ) {
			echo '<p style="color:#b32d2e">' . esc_html( $vi ? 'Related Dish thiếu, khác ngôn ngữ hoặc giá trị SCF không khớp.' : 'Related Dish is missing, wrong-language, or SCF values disagree.' ) . '</p>';
		}
		if ( ! empty( $related['id'] ) ) {
			echo '<p>#' . esc_html( (string) $related['id'] ) . ' · ';
			vfhc_mo_link( $related['id'], $vi ? 'Mở bài liên quan' : 'Open related post' );
			echo '</p>';
		}
		if ( ! empty( $related['hero'] ) ) {
			vfhc_mo_render_image( $related['hero'], $vi, $vi ? 'Ảnh Hero của bài liên quan' : 'Related Hero' ); }
		echo '</details>';
	}
	echo '<details open style="border-top:1px solid #ddd;padding:10px 0"><summary style="cursor:pointer"><strong>' . esc_html( $vi ? 'Bản dịch VI/EN' : 'VI/EN counterpart' ) . '</strong></summary>';
	if ( ! $r['translation'] ) {
		echo '<p class="description">' . esc_html( $vi ? 'Chưa có bản dịch hợp lệ hoặc bạn không có quyền xem.' : 'No valid linked translation, or it is not accessible to your account.' ) . '</p>';
	} else {
		$t = $r['translation'];
		echo '<p>' . esc_html( strtoupper( $t['lang'] ) . ' · #' . $t['id'] ) . ' · ';
		vfhc_mo_link( $t['id'], $vi ? 'Mở bài dịch' : 'Open linked translation' );
		echo '</p>';
		vfhc_mo_render_image( $t['hero'], $vi, $vi ? 'Hero của bản dịch' : 'Translation Hero' );
		if ( 'vfh_dish' === $r['type'] ) {
			$color = $t['keys_match'] ? '#23754b' : '#b32d2e';
			echo '<p style="color:' . esc_attr( $color ) . '"><strong>' . esc_html( $t['keys_match'] ? ( $vi ? 'Stable ingredient keys khớp giữa VI/EN' : 'Stable ingredient keys match' ) : ( $vi ? 'Stable ingredient keys không khớp — cần kiểm tra' : 'Stable ingredient keys differ — review' ) ) . '</strong></p>';
			echo '<ul style="margin-left:20px;list-style:disc">';
			foreach ( $t['ingredients'] as $ingredient ) {
				$media = $ingredient['media'];
				echo '<li>' . esc_html( $ingredient['key'] ? $ingredient['key'] : '(missing key)' ) . ' — #' . esc_html( (string) $media['id'] ) . ' · ' . esc_html( vfhc_mo_status_label( $media['status'], $vi ) );
				if ( $media['id'] && ! empty( $media['mime'] ) ) {
					echo ' · ' . esc_html( $media['alt_missing'] ? ( $vi ? 'thiếu alt' : 'alt missing' ) : ( 'Alt: ' . $media['alt'] ) );
					if ( ! empty( $media['edit_url'] ) ) {
						echo ' · <a href="' . esc_url( $media['edit_url'] ) . '">' . esc_html( $vi ? 'Mở ảnh' : 'Edit image' ) . '</a>';
					}
				}
				foreach ( $media['notes'] as $note ) {
					echo '<div class="description">' . esc_html( $note ) . '</div>';
				}
				echo '</li>';
			}
			echo '</ul>';
			$main_id       = $r['hero']['id'];
			$translated_id = $t['hero']['id'];
			if ( $main_id && $main_id === $translated_id ) {
				echo '<p class="description">' . esc_html( $vi ? 'Hai ngôn ngữ dùng chung Hero attachment: thay alt text sẽ ảnh hưởng cả hai.' : 'Both languages share the Hero attachment: changing its alt text affects both.' ) . '</p>';
			}
			$ours = array();
			foreach ( $r['ingredients'] as $row ) {
				$ours[ $row['key'] ] = $row['media']['id'];
			}
			foreach ( $t['ingredients'] as $row ) {
				if ( $row['key'] && ! empty( $ours[ $row['key'] ] ) && $ours[ $row['key'] ] === $row['media']['id'] ) {
					echo '<p class="description">' . esc_html( sprintf( $vi ? 'Cùng attachment cho %s ở hai ngôn ngữ; alt text là dùng chung.' : 'Shared attachment for %s across languages; alt text is global.', $row['key'] ) ) . '</p>';
				}
			}
		}
	}
	echo '</details>';
	echo '<p class="description">' . esc_html( $vi ? 'Panel chỉ để kiểm tra. Không xác nhận chất lượng crop/alpha thực tế hoặc quyền sử dụng ảnh.' : 'Read-only checks cannot certify actual cropping, transparency or photography rights.' ) . '</p>';
	echo '</div>';
}
