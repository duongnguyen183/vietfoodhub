<?php
/**
 * Dish editor safeguards and content checks.
 * Existing SCF field keys and saved metadata are not migrated or rewritten.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remove duplicate technical reports only from the Dish edit screen.
 *
 * @param string $post_type WordPress post type slug.
 */
function vfhc_dish_ux_remove_clutter( $post_type = '' ) {
	if ( 'vfh_dish' !== $post_type ) {
		return;
	}
	foreach ( array( 'vfhc-translation-workflow', 'vfhc-media-overview', 'vfhc-editorial-readiness' ) as $id ) {
		foreach ( array( 'normal', 'advanced', 'side' ) as $context ) {
			remove_meta_box( $id, 'vfh_dish', $context );
		}
	}
}
add_action( 'add_meta_boxes', 'vfhc_dish_ux_remove_clutter', 999 );
add_action(
	'add_meta_boxes_vfh_dish',
	function () {
		vfhc_dish_ux_remove_clutter( 'vfh_dish' );
	},
	999
);

/**
 * Check whether the current admin screen edits a Dish.
 */
function vfhc_dish_ux_screen() {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
		return false;
	}
	$screen = get_current_screen();
	return $screen && 'vfh_dish' === $screen->post_type && 'post' === $screen->base;
}

/**
 * Resolve the current Dish editor post ID.
 */
function vfhc_dish_ux_post_id() {
	$id = isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display.
	if ( ! $id && isset( $GLOBALS['post']->ID ) ) {
		$id = absint( $GLOBALS['post']->ID );
	}
	return $id && 'vfh_dish' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ? $id : 0;
}

/**
 * Get the real Atlas identity of a translated Region term, when available.
 *
 * @param mixed $term Region term to normalize.
 */
function vfhc_dish_ux_term_region( $term ) {
	if ( ! is_object( $term ) || empty( $term->term_id ) ) {
		return '';
	}
	$identity = '';
	if ( function_exists( 'get_field' ) ) {
		$identity = (string) get_field( 'vfh_atlas_region_key', 'term_' . absint( $term->term_id ) );
	}
	if ( ! in_array( $identity, array( 'north', 'central', 'south' ), true ) && function_exists( 'get_term_meta' ) ) {
		$identity = (string) get_term_meta( absint( $term->term_id ), 'vfh_atlas_region_key', true );
	}
	if ( in_array( $identity, array( 'north', 'central', 'south' ), true ) ) {
		return $identity;
	}
	// Established bilingual slugs: do not infer other unknown Region terms.
	$slugs = array(
		'mien-bac'         => 'north',
		'northern-vietnam' => 'north',
		'north'            => 'north',
		'mien-trung'       => 'central',
		'central-vietnam'  => 'central',
		'central'          => 'central',
		'mien-nam'         => 'south',
		'southern-vietnam' => 'south',
		'south'            => 'south',
	);
	return $slugs[ (string) ( $term->slug ?? '' ) ] ?? '';
}

/**
 * Get the canonical regions assigned to a Dish.
 *
 * @param int $post_id Post ID.
 */
function vfhc_dish_ux_post_regions( $post_id ) {
	$terms = $post_id ? get_the_terms( $post_id, 'vfh_region' ) : array();
	if ( ! is_array( $terms ) ) {
		return array();
	}
	$regions = array();
	foreach ( $terms as $term ) {
		$region = vfhc_dish_ux_term_region( $term );
		if ( $region ) {
			$regions[] = $region;
		}
	}
	return array_values( array_unique( $regions ) );
}

/**
 * A translation is only exposed to editors who can access that post.
 *
 * @param int $post_id Post ID.
 */
function vfhc_dish_ux_partner_ingredients( $post_id ) {
	if ( ! $post_id || ! function_exists( 'pll_get_post_translations' ) || ! function_exists( 'get_field' ) ) {
		return array();
	}
	$translations = (array) pll_get_post_translations( $post_id );
	$language     = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'slug' ) : '';
	$other_lang   = 'vi' === $language ? 'en' : ( 'en' === $language ? 'vi' : '' );
	$partner      = $other_lang ? absint( $translations[ $other_lang ] ?? 0 ) : 0;
	if ( ! $partner || 'vfh_dish' !== get_post_type( $partner ) || ! current_user_can( 'edit_post', $partner ) ) {
		return array();
	}
	$result = array();
	foreach ( (array) get_field( 'vfh_ingredient_stories', $partner ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$key   = (string) ( $row['vfh_ingredient_key'] ?? '' );
		$label = wp_strip_all_tags( (string) ( $row['vfh_ingredient_label'] ?? '' ) );
		if ( preg_match( '/^[a-z0-9_]{2,40}$/', $key ) && '' !== trim( $label ) ) {
			$result[] = array(
				'key'   => $key,
				'label' => $label,
			);
		}
	}
	return array(
		'language' => $other_lang,
		'items'    => $result,
	);
}

/**
 * Reuse one cutout across the Polylang pair without duplicating the attachment.
 *
 * @param int $post_id Post ID.
 */
function vfhc_dish_ux_partner_artwork( $post_id ) {
	if ( ! $post_id || ! function_exists( 'pll_get_post' ) || ! function_exists( 'pll_get_post_language' ) ) {
		return 0;
	}
	$lang  = (string) pll_get_post_language( $post_id, 'slug' );
	$other = 'vi' === $lang ? 'en' : ( 'en' === $lang ? 'vi' : '' );
	if ( ! $other ) {
		return 0;
	}
	$partner = absint( pll_get_post( $post_id, $other ) );
	if ( ! $partner || 'vfh_dish' !== get_post_type( $partner ) ) {
		return 0;
	}
	$art = function_exists( 'get_field' ) ? get_field( 'vfh_atlas_artwork', $partner ) : get_post_meta( $partner, 'vfh_atlas_artwork', true );
	$art = absint( is_array( $art ) ? ( $art['ID'] ?? 0 ) : $art );
	return $art && wp_attachment_is_image( $art ) ? $art : 0;
}

add_action(
	'acf/render_field/key=field_vfh_atlas_artwork',
	function ( $field ) {
		if ( ! vfhc_dish_ux_screen() ) {
			return;
		}
		$value = absint( is_array( $field['value'] ?? 0 ) ? ( $field['value']['ID'] ?? 0 ) : ( $field['value'] ?? 0 ) );
		if ( $value ) {
			return;
		}
		$partner_art = vfhc_dish_ux_partner_artwork( vfhc_dish_ux_post_id() );
		if ( $partner_art ) {
			echo '<p class="description vfhc-dish-shared-art">' . wp_kses_post(
				wp_get_attachment_image(
					$partner_art,
					'thumbnail',
					false,
					array(
						'class' => 'vfhc-dish-shared-thumb',
						'alt'   => '',
					)
				)
			) . '<span>Artwork is shared from the linked translation.</span></p>';
		}
	}
);

/**
 * A small, actionable check; never blocks a Draft Save.
 *
 * @param int   $post_id Post ID.
 * @param array $rows Ingredient or repeater rows under validation.
 * @param mixed $story Dish story content.
 * @param int   $image_id Selected attachment ID.
 * @param array $regions Assigned region keys.
 */
function vfhc_dish_ux_checks( $post_id, $rows, $story, $image_id, $regions ) {
	$issues = array();
	if ( ! $regions ) {
		$issues[] = array(
			'text'   => 'Choose a Region in the sidebar.',
			'target' => '',
		); }
	if ( ! trim( wp_strip_all_tags( (string) $story ) ) ) {
		$issues[] = array(
			'text'   => 'Add the Dish Story in the WordPress editor.',
			'target' => '',
		);
	}
	if ( ! $image_id ) {
		$image_id = vfhc_dish_ux_partner_artwork( $post_id );
		$issues[] = array(
			'text'   => 'Choose a transparent Atlas artwork image.',
			'target' => 'field_vfh_atlas_artwork',
		);
	} elseif ( function_exists( 'vfhc_atlas_v201_valid_cutout' ) && ! vfhc_atlas_v201_valid_cutout( $image_id ) ) {
		$issues[] = array(
			'text'   => 'Atlas artwork needs transparent PNG/WebP, minimum 512 × 512 px.',
			'target' => 'field_vfh_atlas_artwork',
		);
	}
	if ( count( $rows ) > 8 ) {
		$issues[] = array(
			'text'   => 'Only the first 8 ingredient stories appear on the website.',
			'target' => 'field_vfh_ingredient_stories',
		); }
	return $issues;
}

add_filter(
	'acf/prepare_field/key=field_vfh_ui_dish_context',
	function ( $field ) {
		if ( ! vfhc_dish_ux_screen() ) {
			return $field;
		}
		$post_id  = vfhc_dish_ux_post_id();
		$rows     = $post_id && function_exists( 'get_field' ) ? (array) get_field( 'vfh_ingredient_stories', $post_id ) : array();
		$image    = $post_id && function_exists( 'get_field' ) ? get_field( 'vfh_atlas_artwork', $post_id ) : 0;
		$image_id = absint( is_array( $image ) ? ( $image['ID'] ?? 0 ) : $image );
		$issues   = vfhc_dish_ux_checks( $post_id, $rows, $post_id ? get_post_field( 'post_content', $post_id ) : '', $image_id, vfhc_dish_ux_post_regions( $post_id ) );
		$markup   = '<div class="vfhc-dish-content-check" aria-live="polite">';
		$markup  .= '<strong class="vfhc-dish-check-title"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> Content check</strong><ul class="vfhc-dish-check-list">';
		foreach ( $issues as $issue ) {
			$markup .= '<li>' . esc_html( $issue['text'] ) . '</li>';
		}
		$markup          .= '</ul><p class="vfhc-dish-check-ok"' . ( $issues ? ' hidden' : '' ) . '>Content is ready for review.</p></div>';
		$field['message'] = $markup;
		return $field;
	}
);

/**
 * Generate a stable nonsemantic ID only when an ingredient has no ID.
 *
 * @param mixed $value Existing ingredient identifier.
 */
function vfhc_dish_ux_generate_ingredient_id( $value ) {
	if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
		return $value;
	}
	$uuid = function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : '';
	if ( ! $uuid ) {
		return $value; } // Never guess or silently overwrite on unsupported runtimes.
	return 'ing_' . substr( str_replace( '-', '', $uuid ), 0, 16 );
}
add_filter(
	'acf/update_value/key=field_vfh_ingredient_key',
	function ( $value, $post_id ) {
		// This filter targets only the Dish Ingredient Stories subfield. No migration.
		if ( 'vfh_dish' !== get_post_type( function_exists( 'vfhc_post_id_from_context' ) ? vfhc_post_id_from_context( $post_id ) : absint( $post_id ) ) ) {
			return $value;
		}
		return vfhc_dish_ux_generate_ingredient_id( $value );
	},
	5,
	2
);

/**
 * Prevent newly duplicated IDs while tolerating unchanged older conflicts.
 *
 * @param array $rows Ingredient or repeater rows under validation.
 */
function vfhc_dish_ux_key_counts( $rows ) {
	$counts = array();
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$key = trim( (string) ( $row['field_vfh_ingredient_key'] ?? $row['vfh_ingredient_key'] ?? '' ) );
		if ( '' !== $key ) {
			$counts[ $key ] = ( $counts[ $key ] ?? 0 ) + 1;
		}
	}
	return $counts;
}

/**
 * Do not allow the 9th new row. Keep legacy 9+ rows editable without loss.
 *
 * @param array $rows Ingredient or repeater rows under validation.
 * @param int   $prior_count Previously saved row count.
 * @param mixed $prior_rows Previously saved repeater rows.
 */
function vfhc_dish_ux_validate_row_limit( $rows, $prior_count, $prior_rows = array() ) {
	if ( ! is_array( $rows ) ) {
		return true;
	}
	unset( $rows['acfcloneindex'] );
	if ( count( $rows ) > max( 8, absint( $prior_count ) ) ) {
		return 'The Dish page shows up to 8 ingredients. Remove a row before adding another.';
	}
	$prior_keys = vfhc_dish_ux_key_counts( $prior_rows );
	foreach ( vfhc_dish_ux_key_counts( $rows ) as $key => $count ) {
		if ( $count > 1 && $count > max( 1, $prior_keys[ $key ] ?? 0 ) ) {
			return 'Two ingredient rows match the same translation. Choose a different ingredient.';
		}
	}
	return true;
}
add_filter(
	'acf/validate_value/key=field_vfh_ingredient_stories',
	function ( $valid, $value ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$post_id = function_exists( 'vfhc_editor_post_id' ) ? vfhc_editor_post_id() : vfhc_dish_ux_post_id();
		if ( $post_id && 'vfh_dish' !== get_post_type( $post_id ) ) {
			return $valid;
		}
		$previous = $post_id && function_exists( 'get_field' ) ? get_field( 'vfh_ingredient_stories', $post_id, false ) : array();
		return vfhc_dish_ux_validate_row_limit( $value, is_array( $previous ) ? count( $previous ) : 0, is_array( $previous ) ? $previous : array() );
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! vfhc_dish_ux_screen() ) {
			return;
		}
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'vfhc-dish-editor-ux', plugins_url( 'assets/admin/dish-editor.css', dirname( __DIR__ ) . '/vietfoodhub-core.php' ), array(), '0.1.11.19' );
		wp_enqueue_script( 'vfhc-dish-editor-ux', plugins_url( 'assets/admin/dish-editor.js', dirname( __DIR__ ) . '/vietfoodhub-core.php' ), array( 'acf-input' ), '0.1.11.19', true );
		$post_id = vfhc_dish_ux_post_id();
		$post    = $post_id ? get_post( $post_id ) : null;
		wp_localize_script(
			'vfhc-dish-editor-ux',
			'vfhcDishEditor',
			array(
				'artworkFromTranslation' => (bool) vfhc_dish_ux_partner_artwork( $post_id ),
				'postRegions'            => vfhc_dish_ux_post_regions( $post_id ),
				'translation'            => vfhc_dish_ux_partner_ingredients( $post_id ),
				'language'               => ( $post_id && function_exists( 'pll_get_post_language' ) ) ? (string) pll_get_post_language( $post_id, 'slug' ) : 'en',
				'savedStory'             => $post ? (string) $post->post_content : '',
			)
		);
	}
);

/** The standalone 1.1 RC2 plugin is superseded only on the Dish edit screen.
 * Do not deactivate it or alter plugin options: simply avoid its second accordion. */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! vfhc_dish_ux_screen() ) {
			return;
		}
		wp_dequeue_style( 'vfh-kie-editor' );
		wp_dequeue_script( 'vfh-kie-editor' );
	},
	100
);
