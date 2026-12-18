<?php
/**
 * Polylang language helpers, UI translation and language navigation.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the active site language.
 *
 * @return string Language slug (vi or en).
 */
function vfh_lang() {
	return function_exists( 'pll_current_language' ) && 'en' === pll_current_language( 'slug' ) ? 'en' : 'vi';
}

/**
 * Polylang translates UI copy; VI/EN fallbacks work before strings are translated.
 *
 * @param string $key UI dictionary key.
 * @return string Localized text.
 */
function vfh_text( $key ) {
	$words = vfh_copy_dictionary();
	if ( ! isset( $words[ $key ] ) ) {
		return $key;
	}
	$language = vfh_lang();
	$base     = $words[ $key ]['vi'];
	if ( function_exists( 'pll_translate_string' ) ) {
		$translated = pll_translate_string( $base, $language );
		if ( is_string( $translated ) && '' !== trim( $translated ) && ( 'vi' === $language || $translated !== $base ) ) {
			return $translated;
		}
	}
	return $words[ $key ][ $language ];
}

/** Register the Vietnamese source strings in Polylang's translation editor. */
add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( array(
			'VietFoodHub — UI'                 => vfh_ui_copy_dictionary(),
			'VietFoodHub — Editorial defaults' => vfh_editorial_dictionary(),
		) as $group => $dictionary ) {
			foreach ( $dictionary as $key => $pair ) {
				pll_register_string( 'vfh_' . $key, $pair['vi'], $group, strlen( $pair['vi'] ) > 90 );
			}
		}
	}
);

/**
 * Get the Polylang language argument for post queries.
 *
 * @return array Query arguments, or an empty array without Polylang.
 */
function vfh_lang_args() {
	return function_exists( 'pll_current_language' ) && pll_current_language( 'slug' ) ? array( 'lang' => pll_current_language( 'slug' ) ) : array();
}

/**
 * Render links to available translations of the current page.
 */
function vfh_languages() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return;
	}
	$languages = pll_the_languages(
		array(
			'raw'                    => 1,
			'hide_if_no_translation' => 1,
		)
	);
	if ( ! is_array( $languages ) || count( $languages ) < 2 ) {
		return;
	}
	echo '<div class="mobile-nav-language">';
	echo '<span class="mobile-nav-language__label" aria-hidden="true">' . esc_html( vfh_text( 'lang' ) ) . '</span>';
	echo '<nav class="lang-switch" aria-label="' . esc_attr( vfh_text( 'lang' ) ) . '">';
	foreach ( $languages as $language ) {
		echo '<a href="' . esc_url( $language['url'] ) . '" hreflang="' . esc_attr( $language['slug'] ) . '" lang="' . esc_attr( $language['slug'] ) . '"' . ( ! empty( $language['current_lang'] ) ? ' aria-current="page" class="is-current"' : '' ) . '>' . esc_html( strtoupper( $language['slug'] ) ) . '</a>';
	}
	echo '</nav></div>';
}
