<?php
/**
 * Recipe editor interface for structured ingredients.
 * Does not register/save post meta, alter SCF field keys or change translations.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recipe data stays in the SCF group; diagnostic boxes remain available on Dish.
 *
 * @param string $post_type WordPress post type slug.
 */
function vfhc_recipe_ux_remove_clutter( $post_type = '' ) {
	if ( 'vfh_recipe' !== $post_type ) {
		return;
	}
	foreach ( array( 'vfhc-translation-workflow', 'vfhc-media-overview', 'vfhc-editorial-readiness' ) as $id ) {
		foreach ( array( 'normal', 'advanced', 'side' ) as $context ) {
			remove_meta_box( $id, 'vfh_recipe', $context );
		}
	}
}
add_action( 'add_meta_boxes', 'vfhc_recipe_ux_remove_clutter', 999 );
// Catches registration on the post-type-specific hook as well.
add_action(
	'add_meta_boxes_vfh_recipe',
	function () {
		vfhc_recipe_ux_remove_clutter( 'vfh_recipe' );
	},
	999
);

/** Scope CSS strictly to the Recipe editing screen; never load on frontend or Dish. */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'vfh_recipe' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style(
			'vfhc-recipe-editor-ux',
			plugins_url( 'assets/admin/recipe-editor.css', dirname( __DIR__ ) . '/vietfoodhub-core.php' ),
			array(),
			'0.1.11.26'
		);
		wp_enqueue_script(
			'vfhc-recipe-editor-ux',
			plugins_url( 'assets/admin/recipe-editor.js', dirname( __DIR__ ) . '/vietfoodhub-core.php' ),
			array( 'acf-input' ),
			'0.1.11.26',
			true
		);
	}
);

/** Admin UI labels must always be English, regardless of Recipe content language. */
/** Keep the overview concise: show up to three actionable issues from SAVED content. */
function vfhc_recipe_ux_review_hint() {
	$id = 0;
	if ( isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor hint; post type and edit_post capability checked before data is read.
		$id = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
	}
	if ( ! $id || 'vfh_recipe' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! function_exists( 'vfhc_get_readiness_report' ) ) {
		return '';
	}
	$report = vfhc_get_readiness_report( $id );
	if ( empty( $report['checks'] ) || ! is_array( $report['checks'] ) ) {
		return '';
	}
	$priority = array( 'ingredient_rows', 'ingredient_rows_valid', 'step_rows', 'step_rows_valid', 'featured_image', 'hero_alt' );
	$found    = array();
	foreach ( $priority as $code ) {
		foreach ( $report['checks'] as $check ) {
			if ( ( $check['code'] ?? '' ) !== $code || ! in_array( ( $check['severity'] ?? '' ), array( 'error', 'warning' ), true ) ) {
				continue;
			}
			$label   = $check['label'] ?? $code;
			$found[] = esc_html( $label );
			break;
		}
	}
	if ( ! $found ) {
		return '';
	}
	$count   = count( $found );
	$visible = array_slice( $found, 0, 3 );
	$more    = $count > 3 ? ' and other items' : '';
	$header  = 'Review after saving:';
	return '<p class="vfhc-recipe-issues"><strong>' . esc_html( $header ) . '</strong> ' . implode( ' · ', $visible ) . esc_html( $more ) . '</p>';
}

/**
 * Labels/messages only. SCF receives every original field key, name and value.
 * Runs only when an editor actually renders a Recipe field.
 */
add_filter(
	'acf/prepare_field',
	function ( $field ) {
		if ( ! is_admin() || ! is_array( $field ) || empty( $field['key'] ) ) {
			return $field;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'vfh_recipe' !== $screen->post_type ) {
			return $field;
		}
		// R9.1: Keep the searchable Related Dish selector visible. SCF/Select2 owns AJAX and saving.
		if ( 'field_vfh_related_dish' === $field['key'] ) {
			$field['label']        = 'Related Dish';
			$field['instructions'] = 'Search by Dish title. Only published Dishes matching this Recipe language are offered. Save Draft once after selecting; a valid saved link is required before Publish.';
			return $field;
		}
		// Editor labels are always in English. Do not infer UI locale from Polylang post language.
		$labels = array(
			'field_vfh_ui_recipe_tab_essentials'  => '01 · Basics',
			'field_vfh_ui_recipe_basics_help'     => 'Review',
			'field_vfh_prep'                      => 'Prep · min',
			'field_vfh_cook'                      => 'Cook · min',
			'field_vfh_servings'                  => 'Servings',
			'field_vfh_ui_recipe_tab_ingredients' => '02 · Ingredients',
			'field_vfh_ingredients'               => 'Ingredients',
			'field_vfh_ingredient_name'           => 'Ingredient',
			'field_vfh_ingredient_quantity'       => 'Qty',
			'field_vfh_ingredient_unit'           => 'Unit',
			'field_vfh_recipe_ingredient_note'    => 'Note',
			'field_vfh_ingredient_scalable'       => 'Scale with servings',
			'field_vfh_ui_recipe_tab_method'      => '03 · Method',
			'field_vfh_steps'                     => 'Cooking steps',
			'field_vfh_step_instruction'          => 'Step',
			'field_vfh_ui_recipe_tab_notes'       => '04 · Tips & substitutions',
			'field_vfh_cooking_tips'              => 'Cooking tips',
			'field_vfh_ingredient_substitutes'    => 'Ingredient substitutes',
		);
		$key    = $field['key'];
		if ( ! isset( $labels[ $key ] ) ) {
			return $field;
		}
		$field['label'] = $labels[ $key ];
		switch ( $key ) {
			case 'field_vfh_ui_recipe_tab_essentials':
				$field['message'] = '';
				break;
			case 'field_vfh_ui_recipe_basics_help':
				$hint = vfhc_recipe_ux_review_hint();
				if ( ! $hint ) {
					return false; } // No extra instructional block when nothing needs attention.
				$field['message'] = $hint;
				break;
			case 'field_vfh_ui_recipe_tab_ingredients':
				$field['message'] = '';
				break;
			case 'field_vfh_ui_recipe_tab_method':
				$field['message'] = '';
				break;
			case 'field_vfh_ingredient_quantity':
			case 'field_vfh_ingredient_name':
			case 'field_vfh_ingredient_unit':
			case 'field_vfh_recipe_ingredient_note':
			case 'field_vfh_ingredient_scalable':
				$field['instructions'] = '';
				break;
			case 'field_vfh_ingredient_substitutes':
				$field['instructions'] = '';
				break;
		}
		if ( 'field_vfh_ingredients' === $key ) {
			$field['button_label'] = 'Add ingredient';
		} elseif ( 'field_vfh_steps' === $key ) {
			$field['button_label'] = 'Add step';
		}
		return $field;
	},
	20
);

/**
 * Validate either a legacy display line OR an explicit structured name.
 * The hidden legacy child cannot remain required because SCF validates children
 * before the repeater update_value fallback. No values are mutated here.
 *
 * @param mixed $valid Existing SCF validation result.
 * @param array $rows Submitted ingredient rows.
 */
function vfhc_recipe_ux_validate_ingredients( $valid, $rows ) {
	if ( true !== $valid || ! is_array( $rows ) ) {
		return $valid;
	}
	foreach ( $rows as $index => $row ) {
		if ( 'acfcloneindex' === (string) $index ) {
			continue;
		}
		if ( ! is_array( $row ) ) {
			return 'An ingredient row is invalid.';
		}
		$get    = static function ( $field ) use ( $row ) {
			$value = $row[ 'field_vfh_' . $field ] ?? $row[ 'vfh_' . $field ] ?? '';
			return is_scalar( $value ) ? trim( (string) $value ) : '';
		};
		$legacy = $get( 'ingredient_item' );
		$name   = $get( 'ingredient_name' );
		$number = $get( 'ingredient_quantity' );
		$unit   = $get( 'ingredient_unit' );
		if ( '' === $legacy && '' === $name ) {
			return 'Ingredient row ' . ( (int) $index + 1 ) . ': add an ingredient name.';
		}
		if ( '' !== $number && ( ! is_numeric( $number ) || (float) $number < 0 ) ) {
			return 'Ingredient row ' . ( (int) $index + 1 ) . ': quantity must be zero or greater.';
		}
		if ( '' !== $unit && '' === $number && '' !== $name ) {
			return 'Ingredient row ' . ( (int) $index + 1 ) . ': enter a quantity or clear the unit.';
		}
	}
	return true;
}
add_filter( 'acf/validate_value/key=field_vfh_ingredients', 'vfhc_recipe_ux_validate_ingredients', 20, 2 );

/**
 * Format new, explicitly structured ingredients only. Never try to interpret old
 * free-text records such as "1/2 quả" or infer quantities for published recipes.
 * If no structured name is supplied, null signals "keep legacy as it is".
 *
 * @param array $row Raw SCF row (field keys or names).
 * @return string|null.
 */
function vfhc_recipe_ux_display_line( $row ) {
	if ( ! is_array( $row ) ) {
		return null;
	}
	$read = static function ( $key ) use ( $row ) {
		$raw_key = 'ingredient_note' === $key ? 'field_vfh_recipe_ingredient_note' : 'field_vfh_' . $key;
		$raw     = $row[ $raw_key ] ?? $row[ 'field_vfh_' . $key ] ?? $row[ 'vfh_' . $key ] ?? '';
		return is_scalar( $raw ) ? trim( wp_strip_all_tags( (string) $raw ) ) : '';
	};
	$name = $read( 'ingredient_name' );
	if ( '' === $name ) {
		return null;
	}
	$qty  = $read( 'ingredient_quantity' );
	$unit = $read( 'ingredient_unit' );
	$note = $read( 'ingredient_note' );
	// Numeric SCF field is optional; do not fabricate any quantity.
	if ( '' !== $qty && ( ! is_numeric( $qty ) || (float) $qty < 0 ) ) {
		return null;
	}
	$line = trim(
		implode(
			' ',
			array_filter(
				array( $qty, '' !== $qty ? $unit : '', $name ),
				static function ( $v ) {
					return '' !== $v;
				}
			)
		)
	);
	return $note ? $line . ' (' . $note . ')' : $line;
}

/**
 * Defensive fallback for newly created rows. Browser JS normally maintains the
 * legacy field live; the server fills *only blank* legacy lines when structured
 * values are provided, never re-writing existing published text automatically.
 */
add_filter(
	'acf/update_value/key=field_vfh_ingredients',
	function ( $rows ) {
		if ( ! is_array( $rows ) ) {
			return $rows;
		}
		foreach ( $rows as &$row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$key      = array_key_exists( 'field_vfh_ingredient_item', $row ) ? 'field_vfh_ingredient_item' : 'vfh_ingredient_item';
			$existing = isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
			if ( '' !== $existing ) {
				continue;
			}
			$generated = vfhc_recipe_ux_display_line( $row );
			if ( null !== $generated ) {
				$row[ $key ] = $generated;
			}
		}
		unset( $row );
		return $rows;
	},
	10,
	1
);
