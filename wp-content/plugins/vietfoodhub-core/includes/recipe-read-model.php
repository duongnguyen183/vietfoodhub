<?php
/**
 * Read-only Recipe normalization and related Recipe queries.
 * Mirrors the existing Theme formatting rules without any content mutation.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize SCF repeater ingredients; unknown/legacy quantities never auto-scale.
 *
 * @param int $recipe_id Recipe post ID.
 */
function vfhc_read_api_recipe_ingredient_records( $recipe_id ) {
	$recipe_id = absint( $recipe_id );
	if ( ! $recipe_id || 'vfh_recipe' !== get_post_type( $recipe_id ) ) {
		return array();
	}
	return vfhc_read_api_normalize_ingredients( vfhc_read_api_field( $recipe_id, 'vfh_ingredients' ) );
}

/**
 * Pure SCF row normalizer. Useful for read-only regression fixtures.
 *
 * @param mixed $raw Raw SCF ingredient repeater data.
 */
function vfhc_read_api_normalize_ingredients( $raw ) {
	$records = array();
	if ( is_array( $raw ) ) {
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$legacy       = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_item'] ?? '' ) ) );
			$name         = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_name'] ?? '' ) ) );
			$unit         = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_unit'] ?? '' ) ) );
			$note         = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_note'] ?? '' ) ) );
			$quantity_raw = $row['vfh_ingredient_quantity'] ?? null;
			$has_quantity = null !== $quantity_raw && '' !== (string) $quantity_raw && is_numeric( $quantity_raw );
			$quantity     = $has_quantity ? (float) $quantity_raw : null;
			$structured   = '' !== $name && $has_quantity && is_finite( $quantity ) && $quantity >= 0 && $quantity <= 1000000;
			if ( '' === $legacy && ! $structured ) {
				continue;
			}
			$records[] = array(
				'legacy'     => $legacy,
				'name'       => $name,
				'unit'       => $unit,
				'note'       => $note,
				'quantity'   => $structured ? $quantity : null,
				'structured' => (bool) $structured,
				'scalable'   => $structured && array_key_exists( 'vfh_ingredient_scalable', $row ) && '1' === (string) $row['vfh_ingredient_scalable'],
			);
		}
		return $records;
	}
	// A scalar containing only a row count is SCF's legacy repeater metadata.
	if ( ! is_string( $raw ) || '' === trim( $raw ) || ctype_digit( trim( $raw ) ) ) {
		return array();
	}
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$records[] = array(
			'legacy'     => $line,
			'name'       => '',
			'unit'       => '',
			'note'       => '',
			'quantity'   => null,
			'structured' => false,
			'scalable'   => false,
		);
	}
	return $records;
}

/**
 * Read structured cooking steps without interpreting legacy repeater row-count strings.
 *
 * @param int $recipe_id Recipe post ID.
 */
function vfhc_read_api_recipe_step_texts( $recipe_id ) {
	$recipe_id = absint( $recipe_id );
	if ( ! $recipe_id || 'vfh_recipe' !== get_post_type( $recipe_id ) ) {
		return array();
	}
	$raw   = vfhc_read_api_field( $recipe_id, 'vfh_steps' );
	$steps = array();
	if ( is_array( $raw ) ) {
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['vfh_step_instruction'] ) ) {
				continue;
			}
			$text = trim( wp_strip_all_tags( (string) $row['vfh_step_instruction'] ) );
			if ( '' !== $text ) {
				$steps[] = $text;
			}
		}
		return $steps;
	}
	if ( ! is_string( $raw ) || '' === trim( $raw ) || ctype_digit( trim( $raw ) ) ) {
		return array();
	}
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$steps[] = $line;
		}
	}
	return $steps;
}

/**
 * Language-safe related Recipe query. LIMIT applies to published, verified Recipes.
 *
 * @param int $dish_id Dish post ID.
 * @param int $limit Maximum number of related Recipes.
 */
function vfhc_read_api_dish_recipes( $dish_id, $limit = 12 ) {
	$dish_id = absint( $dish_id );
	if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || 'publish' !== get_post_status( $dish_id ) ) {
		return array();
	}
	$language  = vfhc_read_api_language( $dish_id );
	$arguments = array(
		'post_type'           => 'vfh_recipe',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, min( 100, absint( $limit ) ) ),
		'suppress_filters'    => false,
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded published Recipe lookup uses the canonical SCF Dish relation.
			array(
				'key'     => 'vfh_related_dish',
				'value'   => $dish_id,
				'compare' => '=',
				'type'    => 'NUMERIC',
			),
		),
	);
	if ( $language ) {
		$arguments['lang'] = $language;
	}
	$posts = get_posts( $arguments );
	$valid = array();
	foreach ( $posts as $post ) {
		$id = absint( $post->ID ?? 0 );
		if ( ! $id || 'vfh_recipe' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			continue;
		}
		$linked = vfhc_read_api_post_id( vfhc_read_api_field( $id, 'vfh_related_dish' ) );
		if ( $linked !== $dish_id || true !== vfhc_validate_recipe_dish_relation( $id, $dish_id ) ) {
			continue;
		}
		if ( $language && vfhc_read_api_language( $id ) !== $language ) {
			continue;
		}
		$valid[] = $post;
	}
	return $valid;
}
