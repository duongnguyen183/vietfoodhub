<?php
/**
 * Shared content, image and search helpers for templates.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read SCF fields with a legacy scalar fallback for v0.1.0.
 *
 * @param string $name    SCF field name.
 * @param int    $post_id Post ID.
 */
function vfh_field( $name, $post_id ) {
	if ( function_exists( 'get_field' ) ) {
		$value = get_field( $name, $post_id );
		if ( false !== $value && null !== $value && '' !== $value ) {
			return $value;
		}
	}
	return get_post_meta( $post_id, $name, true );
}
/**
 * Get the published Dish linked to a Recipe.
 *
 * @param int $recipe_id Recipe post ID.
 * @return int Dish post ID, or 0 if the relation is invalid.
 */
function vfh_dish_id( $recipe_id ) {
	$value = vfh_field( 'vfh_related_dish', $recipe_id );
	if ( $value instanceof WP_Post ) {
		$value = (int) $value->ID;
	}
	if ( is_array( $value ) && isset( $value['ID'] ) ) {
		$value = absint( $value['ID'] );
	}
	$dish_id = absint( $value );
	if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || 'publish' !== get_post_status( $dish_id ) ) {
		return 0;
	}
	// Do not link a Recipe to a different-language Dish even if legacy meta is invalid.
	if ( function_exists( 'pll_get_post_language' ) ) {
		$recipe_lang = pll_get_post_language( $recipe_id, 'slug' );
		$dish_lang   = pll_get_post_language( $dish_id, 'slug' );
		if ( $recipe_lang && ( ! $dish_lang || $dish_lang !== $recipe_lang ) ) {
			return 0;
		}
	}
	return $dish_id;
}
/**
 * Return plain ingredient/step lines from SCF repeaters or legacy text.
 *
 * @param int    $post_id  Recipe post ID.
 * @param string $name     SCF repeater field name.
 * @param string $subfield Repeater subfield name.
 * @return array Ingredient or step text lines.
 */
function vfh_recipe_lines( $post_id, $name, $subfield ) {
	$value = vfh_field( $name, $post_id );
	if ( is_array( $value ) ) {
		$items = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) || ! isset( $row[ $subfield ] ) ) {
				continue;
			}
			$text = trim( wp_strip_all_tags( (string) $row[ $subfield ] ) );
			if ( '' !== $text ) {
				$items[] = $text;
			}
		}
		return $items;
	}
	// SCF repeaters store row count numerically; it must never appear as an ingredient.
	if ( ! is_string( $value ) || '' === trim( $value ) || ctype_digit( trim( $value ) ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $value ) ), 'strlen' ) );
}

/**
 * Get the fallback image source post for a Dish or Recipe.
 *
 * @param int $post_id Post ID.
 * @return int Source post ID, or 0 if no related Dish exists.
 */
function vfh_image_source_id( $post_id ) {
	$post_id = (int) $post_id;
	if ( 'vfh_recipe' !== get_post_type( $post_id ) ) {
		return $post_id;
	}
	$dish_id = vfh_dish_id( $post_id );
	return $dish_id > 0 && 'vfh_dish' === get_post_type( $dish_id ) ? $dish_id : 0;
}
/**
 * Resolve the image URL, falling back to the theme placeholder.
 *
 * @param int $post_id Post ID.
 * @return string Image URL.
 */
function vfh_image_url( $post_id ) {
	$post_id  = (int) $post_id;
	$resolved = function_exists( 'vfh_media_resolve' ) ? vfh_media_resolve( $post_id ) : array( 'id' => 0 );
	if ( ! empty( $resolved['id'] ) ) {
		$url = wp_get_attachment_image_url( (int) $resolved['id'], 'large' );
		if ( $url ) {
			return $url;
		}
	}
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail_url( $post_id, 'large' );
	}
	$source = vfh_image_source_id( $post_id );
	if ( $source && $source !== $post_id && has_post_thumbnail( $source ) ) {
		return get_the_post_thumbnail_url( $source, 'large' );
	}
	return get_theme_file_uri( 'assets/images/fallback.svg' );
}
/**
 * Render a post image with localized alt text and loading attributes.
 *
 * @param int    $post_id Post ID.
 * @param string $css_class   CSS class for the image.
 * @param bool   $eager   Whether to load the image eagerly.
 * @return string Image markup.
 */
function vfh_image( $post_id, $css_class = '', $eager = false ) {
	$post_id  = (int) $post_id;
	$resolved = function_exists( 'vfh_media_resolve' ) ? vfh_media_resolve( $post_id ) : array( 'id' => 0 );
	$source   = has_post_thumbnail( $post_id ) ? $post_id : vfh_image_source_id( $post_id );
	// A shared VI/EN attachment may have no Media Library alt text. Always
	// provide the localized current post title instead of another language's.
	$alt  = $post_id ? get_the_title( $post_id ) : '';
	$attr = array(
		'class'    => $css_class,
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
		'alt'      => $alt,
	);
	if ( $eager ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( ! empty( $resolved['id'] ) ) {
		$html = wp_get_attachment_image( (int) $resolved['id'], 'large', false, $attr );
		if ( $html ) {
			return $html;
		}
	}
	// Legacy fallback remains for content without an SCF artwork association.
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, 'large', $attr );
	}
	if ( $source && $source !== $post_id && has_post_thumbnail( $source ) ) {
		return get_the_post_thumbnail( $source, 'large', $attr );
	}
	$src       = vfh_image_url( $post_id );
	$attr_html = '';
	foreach ( $attr as $k => $v ) {
		$attr_html .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return '<img src="' . esc_url( $src ) . '" width="800" height="600"' . $attr_html . ' />';
}

/**
 * Search box for VietFoodHub.
 *
 * @param string $extra Additional CSS class and input ID suffix.
 */
function vfh_search_box( $extra = '' ) {
	echo '<form role="search" method="get" class="search-form ' . esc_attr( $extra ) . '" action="' . esc_url( function_exists( 'pll_home_url' ) ? pll_home_url( vfh_lang() ) : home_url( '/' ) ) . '">';
	echo '<label class="screen-reader-text" for="vfh-search-' . esc_attr( $extra ? $extra : 'main' ) . '">' . esc_html( vfh_text( 'search' ) ) . '</label>';
	echo '<svg class="search-glass" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.7" cy="10.7" r="6.7" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 5 5" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>';
	echo '<input id="vfh-search-' . esc_attr( $extra ? $extra : 'main' ) . '" type="search" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( vfh_text( 'search_placeholder' ) ) . '" />';
	echo '<button type="submit">' . esc_html( vfh_text( 'search' ) ) . '</button></form>';
}
