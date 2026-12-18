<?php
/**
 * Theme supports, navigation menus and custom image sizes.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_image_size( 'vfh-cutout-384', 384, 384, false );
		add_image_size( 'vfh-cutout-512', 512, 512, false );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		register_nav_menus(
			array(
				'primary' => 'Main navigation',
				'footer'  => 'Footer navigation',
			)
		);
		// VI/EN UI is supplied by Polylang dictionaries; there are no theme .mo catalogs.
	}
);

/**
 * Keep custom cutout variants opt-in through the scoped media CLI tool.
 * Normal WordPress uploads and missing-size repair leave them opt-in.
 *
 * @param array $sizes Intermediate sizes scheduled by WordPress.
 * @return array Remaining intermediate sizes.
 */
function vfh_manual_cutout_sizes( $sizes ) {
	unset( $sizes['vfh-cutout-384'], $sizes['vfh-cutout-512'] );
	return $sizes;
}
add_filter( 'intermediate_image_sizes_advanced', 'vfh_manual_cutout_sizes' );
add_filter( 'wp_get_missing_image_subsizes', 'vfh_manual_cutout_sizes' );
