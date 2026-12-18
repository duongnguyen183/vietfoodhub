<?php
/**
 * Frontend assets, body classes and site icon fallback.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check the complete release-specific local font pack once per request.
 *
 * @return bool Whether local font assets are available.
 */
function vfh_local_fonts_ready() {
	static $ready = null;
	if ( null !== $ready ) {
		return $ready;
	}
	$ready = false;
	$dir   = get_theme_file_path( 'assets/fonts/r16-4-1' );
	if ( ! is_readable( $dir . '/fonts.css' ) || ! is_readable( $dir . '/manifest.json' ) ) {
		return $ready;
	}
	foreach ( array( 'noto-sans-normal', 'noto-serif-normal', 'noto-serif-italic' ) as $face ) {
		foreach ( array( 'latin', 'latin-ext', 'vietnamese' ) as $subset ) {
			if ( ! is_readable( $dir . '/' . $face . '-' . $subset . '.woff2' ) ) {
				return $ready;
			}
		}
	}
	$ready = true;
	return $ready;
}

/**
 * Select the compact pack only when the original and derived files are present.
 * The original local pack remains the fallback for rare characters and failed builds.
 *
 * @return string Local font stylesheet path, or empty string.
 */
function vfh_local_font_stylesheet() {
	if ( ! vfh_local_fonts_ready() ) {
		return '';
	}
	$compact = 'assets/fonts/r16-4-1-1';
	$dir     = get_theme_file_path( $compact );
	$files   = array(
		'fonts.css',
		'manifest.json',
		'NotoSans-OFL.txt',
		'NotoSerif-OFL.txt',
		'noto-sans-normal-compact-ext.woff2',
		'noto-serif-normal-compact-ext.woff2',
		'noto-serif-italic-compact-ext.woff2',
	);
	foreach ( $files as $file ) {
		if ( ! is_readable( $dir . '/' . $file ) ) {
			return 'assets/fonts/r16-4-1/fonts.css';
		}
	}
	return $compact . '/fonts.css';
}

/**
 * Preload only the common Latin body face; other subsets load on demand.
 *
 * @param array $resources Existing preload resources.
 * @return array Preload resources.
 */
function vfh_preload_local_font( $resources ) {
	if ( vfh_local_fonts_ready() ) {
		$resources[] = array(
			'href'        => get_theme_file_uri( 'assets/fonts/r16-4-1/noto-sans-normal-latin.woff2' ),
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
	}
	return $resources;
}
add_filter( 'wp_preload_resources', 'vfh_preload_local_font' );

/**
 * Use the generated homepage cascade only with the parent Theme and a ready asset.
 * Child themes and site-specific style integrations can retain separate handles.
 *
 * @return bool Whether the homepage bundle is safe to use.
 */
function vfh_use_homepage_css_bundle() {
	return is_front_page() && ! is_child_theme() && is_readable( get_theme_file_path( 'assets/css/homepage-critical.css' ) ) && apply_filters( 'vfh_homepage_css_bundle_enabled', true );
}

/**
 * Keep the original stylesheet handle even when its CSS lives in the home bundle.
 * Register aliases explicitly: wp_enqueue_style() does not register a false source.
 *
 * @param string $handle  Stylesheet handle.
 * @param string $asset   Theme-relative path.
 * @param array  $deps    Stylesheet dependencies.
 * @param string $version Asset version.
 * @param bool   $bundled Whether the stylesheet is already in the home bundle.
 */
function vfh_enqueue_theme_style( $handle, $asset, $deps, $version, $bundled ) {
	if ( $bundled ) {
		wp_register_style( $handle, false, $deps, $version );
		wp_enqueue_style( $handle );
		return;
	}
	wp_enqueue_style( $handle, get_theme_file_uri( $asset ), $deps, $version );
}

/**
 * Enqueue a footer script with WordPress's dependency-aware deferred strategy.
 * Older WordPress versions ignore the strategy and keep normal footer loading.
 *
 * @param string $handle  Script handle.
 * @param string $asset   Theme-relative path.
 * @param array  $deps    Script dependencies.
 * @param string $version Asset version.
 */
function vfh_enqueue_deferred_script( $handle, $asset, $deps, $version ) {
	wp_enqueue_script( $handle, get_theme_file_uri( $asset ), $deps, $version, true );
	wp_script_add_data( $handle, 'strategy', 'defer' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$v = wp_get_theme()->get( 'Version' );
		// Prefer the compact font pack when all required files are present.
		$font_stylesheet = vfh_local_font_stylesheet();
		if ( '' !== $font_stylesheet ) {
			$font_url = get_theme_file_uri( $font_stylesheet );
			wp_enqueue_style( 'vietfoodhub-serif', $font_url, array(), $v );
			// Let WordPress inline the small local font declarations on the Homepage.
			// Keep the registered URL so Core can retain the normal link if it declines.
			if ( is_front_page() && ! is_child_theme() && function_exists( 'wp_maybe_inline_styles' ) && version_compare( get_bloginfo( 'version' ), '5.9', '>=' ) && apply_filters( 'vfh_homepage_inline_font_css_enabled', true ) ) {
				$font_origin = wp_parse_url( $font_url );
				$site_origin = wp_parse_url( home_url( '/' ) );
				// Core rewrites relative URLs to root-relative paths; do not inline CDN CSS.
				if ( ! empty( $font_origin['host'] ) && ! empty( $site_origin['host'] ) && ( $font_origin['scheme'] ?? '' ) === ( $site_origin['scheme'] ?? '' ) && $font_origin['host'] === $site_origin['host'] && ( $font_origin['port'] ?? null ) === ( $site_origin['port'] ?? null ) ) {
					wp_style_add_data( 'vietfoodhub-serif', 'path', get_theme_file_path( $font_stylesheet ) );
				}
			}
		} else {
			// Preserve the previous typography until the optional CLI setup succeeds.
			wp_enqueue_style( 'vietfoodhub-serif', 'https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;500;600;700;800&family=Noto+Serif:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700;1,800&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Remote Google Fonts CSS has its own cache policy; null avoids adding a WordPress version query.
		}
		$home_bundle = vfh_use_homepage_css_bundle();
		$main_css    = $home_bundle ? 'assets/css/homepage-critical.css' : 'assets/css/main.css';
		wp_enqueue_style( 'vietfoodhub-main', get_theme_file_uri( $main_css ), array( 'vietfoodhub-serif' ), $v );
		// Establish first-paint geometry before the body is parsed, without another HTTP request.
		if ( is_front_page() || is_post_type_archive( 'vfh_recipe' ) || is_post_type_archive( 'vfh_dish' ) ) {
			$layout_script = get_theme_file_path( is_post_type_archive( 'vfh_dish' ) ? 'assets/js/dish-layout-bootstrap.js' : 'assets/js/layout-bootstrap.js' );
			if ( is_readable( $layout_script ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a fixed, local Theme asset; no remote URL or user input.
				$layout_source = file_get_contents( $layout_script );
				if ( is_string( $layout_source ) && '' !== $layout_source ) {
					wp_register_script( 'vietfoodhub-layout-bootstrap', false, array(), $v, false );
					wp_add_inline_script( 'vietfoodhub-layout-bootstrap', $layout_source );
					wp_enqueue_script( 'vietfoodhub-layout-bootstrap' );
				}
			}
		}

		// The pinned Homepage Atlas uses GSAP/ScrollTrigger. Current Collection
		// templates have no reveal targets and do not require these libraries.
		$needs_gsap = is_front_page();
		if ( $needs_gsap ) {
			vfh_enqueue_deferred_script( 'vfh-gsap', 'assets/vendor/gsap/gsap.min.js', array(), '3.15.0' );
			vfh_enqueue_deferred_script( 'vfh-scrolltrigger', 'assets/vendor/gsap/ScrollTrigger.min.js', array( 'vfh-gsap' ), '3.15.0' );
		}
		vfh_enqueue_deferred_script( 'vietfoodhub-site', 'assets/js/site.js', $needs_gsap ? array( 'vfh-gsap', 'vfh-scrolltrigger' ) : array(), $v );
		// One single scroll-driven culinary atlas. The old chapter scripts are not loaded.
		if ( is_front_page() ) {
			// The generated homepage CSS already contains this cascade; retain the dependency handle.
			vfh_enqueue_theme_style( 'vietfoodhub-atlas', 'assets/css/atlas.css', array( 'vietfoodhub-main' ), $v, $home_bundle );
			vfh_enqueue_deferred_script( 'vietfoodhub-atlas-geo', 'assets/js/atlas-geo.js', array(), $v );
			vfh_enqueue_deferred_script( 'vietfoodhub-atlas-strip', 'assets/js/atlas-strip.js', array(), $v );
			vfh_enqueue_deferred_script( 'vietfoodhub-atlas-home', 'assets/js/atlas-home.js', array( 'vfh-gsap', 'vfh-scrolltrigger', 'vietfoodhub-atlas-geo', 'vietfoodhub-atlas-strip' ), $v );
		}
		// The Dish collection uses the existing curated R2 cutouts; no content writes.
		if ( is_post_type_archive( 'vfh_dish' ) ) {
			wp_enqueue_style( 'vietfoodhub-dish-archive', get_theme_file_uri( 'assets/css/dish-archive.css' ), array( 'vietfoodhub-main' ), $v );
			vfh_enqueue_deferred_script( 'vietfoodhub-dish-archive', 'assets/js/dish-archive.js', array(), $v );
		}
		if ( is_post_type_archive( 'vfh_recipe' ) ) {
			wp_enqueue_style( 'vietfoodhub-recipe-archive', get_theme_file_uri( 'assets/css/recipe-archive.css' ), array( 'vietfoodhub-main' ), $v );
			vfh_enqueue_deferred_script( 'vietfoodhub-recipe-archive', 'assets/js/recipe-archive.js', array(), $v );
		}
		if ( is_singular( 'vfh_recipe' ) ) {
			wp_enqueue_style( 'vietfoodhub-recipe-editorial', get_theme_file_uri( 'assets/css/recipe-editorial.css' ), array( 'vietfoodhub-main' ), $v );
			vfh_enqueue_deferred_script( 'vietfoodhub-recipe-editorial', 'assets/js/recipe-editorial.js', array(), $v );
		}
		if ( is_singular( 'vfh_dish' ) ) {
			wp_enqueue_style( 'vietfoodhub-dish-editorial', get_theme_file_uri( 'assets/css/dish-editorial.css' ), array( 'vietfoodhub-main' ), $v );
			vfh_enqueue_deferred_script( 'vietfoodhub-dish-editorial', 'assets/js/dish-editorial.js', array(), $v );
			wp_enqueue_style( 'vietfoodhub-dish-detail-polish', get_theme_file_uri( 'assets/css/dish-detail-polish.css' ), array( 'vietfoodhub-dish-editorial' ), $v );
		}
		// Brand styles are deliberately last; homepage art-direction overrides remain intact.
		$brand_dependencies = is_front_page() ? array( 'vietfoodhub-atlas' ) : array( 'vietfoodhub-main' );
		vfh_enqueue_theme_style( 'vietfoodhub-brand-identity', 'assets/css/brand-identity.css', $brand_dependencies, $v, $home_bundle );
		vfh_enqueue_theme_style( 'vietfoodhub-footer-refinement', 'assets/css/footer-refinement.css', array( 'vietfoodhub-brand-identity' ), $v, $home_bundle );
		// The Atlas has its own viewport geometry and header styles.
		// Never load the generic internal-page header overrides on the Homepage.
		if ( ! is_front_page() ) {
			wp_enqueue_style( 'vietfoodhub-header-refinement', get_theme_file_uri( 'assets/css/header-refinement.css' ), array( 'vietfoodhub-footer-refinement' ), $v );
		}
		// Load mobile navigation after page-specific styles.
		$nav_dependency = is_front_page() ? 'vietfoodhub-footer-refinement' : 'vietfoodhub-header-refinement';
		vfh_enqueue_theme_style( 'vietfoodhub-mobile-navigation', 'assets/css/mobile-navigation.css', array( $nav_dependency ), $v, $home_bundle );
		// Enqueue the no-JavaScript navigation fallback.
		// The style_loader_tag filter wraps its link in <noscript>.
		wp_enqueue_style( 'vietfoodhub-no-script-navigation', get_theme_file_uri( 'assets/css/no-script-navigation.css' ), array( 'vietfoodhub-mobile-navigation' ), $v );
	}
);

/**
 * Only load the accessible mobile navigation fallback when JavaScript is disabled.
 *
 * @param string $html   WordPress-generated stylesheet link.
 * @param string $handle Stylesheet handle.
 * @return string Stylesheet link wrapped in noscript when appropriate.
 */
add_filter(
	'style_loader_tag',
	static function ( $html, $handle ) {
		if ( 'vietfoodhub-no-script-navigation' !== $handle ) {
			return $html;
		}
		return '<noscript>' . $html . '</noscript>';
	},
	10,
	2
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_front_page() ) {
			$classes[] = 'vfh-atlas-body';
		}
		return $classes;
	}
);

/** Theme favicon on local/untouched sites; respect a WordPress Site Icon if configured. */
add_action(
	'wp_head',
	function () {
		if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
			return;
		}
		$base = get_theme_file_uri( 'assets/images/brand/' );
		echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( $base . 'favicon.svg' ) . '">' . "\n";
		echo '<link rel="icon" type="image/png" sizes="16x16" href="' . esc_url( $base . 'favicon-16.png' ) . '">' . "\n";
		echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $base . 'favicon-32.png' ) . '">' . "\n";
		echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $base . 'apple-touch-icon.png' ) . '">' . "\n";
	},
	20
);
