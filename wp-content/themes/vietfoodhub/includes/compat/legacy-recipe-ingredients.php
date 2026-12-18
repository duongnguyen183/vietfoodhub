<?php
/**
 * Legacy SCF ingredient normalization for older Core versions.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build rows from SCF without attempting to parse legacy quantities.
 *
 * @param int $post_id Post ID.
 */
function vfh_recipe_legacy_ingredient_records( $post_id ) {
	$raw  = vfh_field( 'vfh_ingredients', $post_id );
	$rows = array();
	if ( is_array( $raw ) ) {
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$legacy     = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_item'] ?? '' ) ) );
			$name       = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_name'] ?? '' ) ) );
			$unit       = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_unit'] ?? '' ) ) );
			$note       = trim( wp_strip_all_tags( (string) ( $row['vfh_ingredient_note'] ?? '' ) ) );
			$qty_raw    = $row['vfh_ingredient_quantity'] ?? null;
			$has_qty    = null !== $qty_raw && '' !== (string) $qty_raw && is_numeric( $qty_raw );
			$qty        = $has_qty ? (float) $qty_raw : null;
			$structured = '' !== $name && $has_qty && is_finite( $qty ) && $qty >= 0 && $qty <= 1000000;
			if ( '' === $legacy && ! $structured ) {
				continue;
			}
			$rows[] = array(
				'legacy'     => $legacy,
				'name'       => $name,
				'unit'       => $unit,
				'note'       => $note,
				'quantity'   => $structured ? $qty : null,
				'structured' => $structured,
				// For rows where a quantity should remain fixed, set the new switch to false.
				'scalable'   => $structured && array_key_exists( 'vfh_ingredient_scalable', $row ) && '1' === (string) $row['vfh_ingredient_scalable'],
			);
		}
		return $rows;
	}
	foreach ( vfh_recipe_lines( $post_id, 'vfh_ingredients', 'vfh_ingredient_item' ) as $line ) {
		$rows[] = array(
			'legacy'     => $line,
			'name'       => '',
			'unit'       => '',
			'note'       => '',
			'quantity'   => null,
			'structured' => false,
			'scalable'   => false,
		);
	}
	return $rows;
}
