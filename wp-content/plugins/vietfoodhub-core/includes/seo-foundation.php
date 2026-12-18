<?php
/**
 * Native-first SEO foundation for VietFoodHub public content.
 * No persistence, routing or translation mutations; native sitemap policy only.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared ownership check for HTML metadata and native sitemap registration.
 * The opt-out filter must be usable before the main query is available.
 *
 * @return bool
 */
function vfhc_seo_policy_enabled() {
	foreach ( array( 'WPSEO_VERSION', 'RANK_MATH_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION', 'THE_SEO_FRAMEWORK_VERSION', 'TSF_VERSION' ) as $provider ) {
		if ( defined( $provider ) ) {
			return false;
		}
	}

	return (bool) apply_filters( 'vfhc_seo_enabled', true );
}

/**
 * Limit SEO output to public HTML requests.
 *
 * @return bool
 */
function vfhc_seo_enabled() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_embed() || is_preview() || is_404() ) {
		return false;
	}

	return vfhc_seo_policy_enabled();
}

/**
 * Exclude native author sitemaps without changing global sitemap enablement.
 * Registration runs before the main query; do not use HTML conditionals here.
 *
 * @param WP_Sitemaps_Provider|false|null $provider Existing provider or veto.
 * @param string                          $name     Provider name.
 * @return WP_Sitemaps_Provider|false|null
 */
function vfhc_seo_sitemap_provider( $provider, $name ) {
	if ( 'users' === $name && vfhc_seo_policy_enabled() ) {
		return null;
	}
	return $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'vfhc_seo_sitemap_provider', 20, 2 );

/**
 * Current language, without assuming that the default language is Vietnamese.
 *
 * @return string
 */
function vfhc_seo_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
	if ( ! $language ) {
		$language = substr( get_locale(), 0, 2 );
	}
	return in_array( $language, array( 'vi', 'en' ), true ) ? $language : '';
}

/**
 * Identify the two owned archives, independently of their localized URLs.
 *
 * @return string
 */
function vfhc_seo_archive_type() {
	foreach ( array( 'vfh_dish', 'vfh_recipe' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			return $type;
		}
	}
	return '';
}

/**
 * Recognize collection query variants, including empty, invalid and legacy
 * parameters. Presence is enough; never read or interpolate their values.
 * A real vfh_region taxonomy request is not a collection filter.
 *
 * @return bool
 */
function vfhc_seo_collection_variant() {
	$type = vfhc_seo_archive_type();
	$keys = array();
	if ( 'vfh_dish' === $type ) {
		$keys = array( 'vfh_dish_q', 'vfh_region_filter', 'vfh_region' );
	} elseif ( 'vfh_recipe' === $type ) {
		$keys = array( 'vfh_recipe_q', 'vfh_recipe_region', 'vfh_recipe_sort' );
	}
	foreach ( $keys as $key ) {
		if ( isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only key presence, no value is consumed.
			return true;
		}
	}
	return false;
}

/**
 * Add only restrictive directives to native WordPress robots policy.
 * Do not remove global noindex, nofollow or existing restrictions.
 *
 * @param array $robots Existing WordPress directives.
 * @return array
 */
function vfhc_seo_robots( $robots ) {
	if ( vfhc_seo_enabled() && ( is_author() || is_search() || vfhc_seo_collection_variant() ) ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'vfhc_seo_robots', 20 );

/**
 * Localized copy for the home and the two main collections.
 *
 * @param string $context Content context.
 * @param string $language Current language.
 * @return array
 */
function vfhc_seo_copy( $context, $language ) {
	$copy = array(
		'vi' => array(
			'home'       => array( 'Ẩm thực Việt Nam – Bản đồ món ngon ba miền', 'Khám phá ẩm thực Việt Nam qua bản đồ món ăn ba miền, câu chuyện văn hóa và công thức nấu ăn tại VietFoodHub.' ),
			'vfh_dish'   => array( 'Món ăn Việt Nam – Khám phá hương vị ba miền', 'Khám phá món ăn đặc trưng của miền Bắc, miền Trung và miền Nam Việt Nam, cùng câu chuyện và công thức liên quan.' ),
			'vfh_recipe' => array( 'Công thức món Việt', 'Tìm công thức món Việt theo vùng miền, với nguyên liệu, thời gian chế biến và các bước hướng dẫn nấu ăn.' ),
		),
		'en' => array(
			'home'       => array( 'Vietnamese Cuisine – A Living Culinary Atlas', 'Explore Vietnamese cuisine through a regional food atlas, cultural stories and recipes from northern, central and southern Vietnam.' ),
			'vfh_dish'   => array( 'Vietnamese Dishes – Explore Regional Flavours', 'Discover dishes from northern, central and southern Vietnam, with cultural stories and related recipes.' ),
			'vfh_recipe' => array( 'Vietnamese Recipes', 'Explore Vietnamese recipes by region, with ingredients, cooking times and step-by-step instructions.' ),
		),
	);
	return $copy[ $language ][ $context ] ?? array();
}

/**
 * Localize WordPress title parts without printing another title element.
 * Singular content titles, term names, search and native page parts stay native.
 *
 * @param array $parts Existing title parts.
 * @return array
 */
function vfhc_seo_title_parts( $parts ) {
	if ( ! vfhc_seo_enabled() || is_search() ) {
		return $parts;
	}
	$context = is_front_page() ? 'home' : vfhc_seo_archive_type();
	$copy    = vfhc_seo_copy( $context, vfhc_seo_language() );
	if ( $copy ) {
		$parts['title'] = $copy[0];
		if ( 'home' === $context ) {
			unset( $parts['tagline'] );
			$parts['site'] = get_bloginfo( 'name', 'display' );
		}
	}
	return $parts;
}
add_filter( 'document_title_parts', 'vfhc_seo_title_parts', 20 );

/**
 * Normalize editorial text without running content filters or shortcodes.
 *
 * @param string $text Raw editorial text.
 * @return string
 */
function vfhc_seo_description_text( $text ) {
	$text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = wp_strip_all_tags( strip_shortcodes( $text ), true );
	$text = trim( preg_replace( '/\s+/u', ' ', wp_check_invalid_utf8( $text ) ) ?? '' );
	return $text;
}

/**
 * Get description from actual content or approved static collection copy.
 * Empty/private posts and noindex query variants get no invented description.
 *
 * @return string
 */
function vfhc_seo_description() {
	if ( ! vfhc_seo_enabled() || is_search() || vfhc_seo_collection_variant() ) {
		return '';
	}
	$language = vfhc_seo_language();
	if ( ! $language ) {
		return '';
	}
	$context = is_front_page() ? 'home' : vfhc_seo_archive_type();
	$copy    = vfhc_seo_copy( $context, $language );
	$text    = $copy ? $copy[1] : '';
	if ( is_singular( array( 'vfh_dish', 'vfh_recipe' ) ) ) {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return '';
		}
		$text = vfhc_seo_description_text( $post->post_excerpt );
		if ( '' === $text ) {
			$text = vfhc_seo_description_text( $post->post_content );
		}
	} elseif ( is_tax( array( 'vfh_region', 'vfh_dish_category' ) ) ) {
		$term = get_queried_object();
		if ( ! $term instanceof WP_Term ) {
			return '';
		}
		$text = vfhc_seo_description_text( $term->description );
		if ( '' === $text ) {
			$text = vfhc_seo_description_text(
				'vi' === $language
				? 'Khám phá các món ăn Việt Nam thuộc nhóm ' . $term->name . ' tại VietFoodHub.'
				: 'Explore Vietnamese dishes in the ' . $term->name . ' collection at VietFoodHub.'
			);
		}
	}
	$page = max( 1, absint( get_query_var( 'paged' ) ) );
	if ( '' !== $text && $page > 1 && ( $context || is_tax( array( 'vfh_region', 'vfh_dish_category' ) ) ) ) {
		$text = ( 'vi' === $language ? 'Trang ' : 'Page ' ) . $page . '. ' . $text;
	}
	return trim( wp_html_excerpt( $text, 160, '…' ) );
}

/**
 * Construct an archive canonical from WordPress-owned base URLs, not raw
 * request paths or arbitrary query values. Preserve URL language arguments
 * if the site's permalink configuration uses them.
 *
 * @return string
 */
function vfhc_seo_archive_canonical() {
	if ( ! vfhc_seo_enabled() || is_singular() || is_search() || vfhc_seo_collection_variant() ) {
		return '';
	}
	$type = vfhc_seo_archive_type();
	$url  = '';
	if ( $type ) {
		$url = get_post_type_archive_link( $type );
	} elseif ( is_tax( array( 'vfh_region', 'vfh_dish_category' ) ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$url = get_term_link( $term );
		}
	}
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}
	$page = max( 1, absint( get_query_var( 'paged' ) ) );
	if ( $page > 1 ) {
		global $wp_rewrite;
		if ( ! $wp_rewrite->using_permalinks() || false !== strpos( $url, '?' ) ) {
			$url = add_query_arg( 'paged', $page, $url );
		} else {
			$url = user_trailingslashit( trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $page, 'paged' );
		}
	}
	return $url;
}

/**
 * Add only missing owned head metadata; native singular canonical remains
 * untouched. No script, stylesheet, query mutation or explicit database query.
 */
function vfhc_seo_head() {
	$description = vfhc_seo_description();
	$canonical   = vfhc_seo_archive_canonical();
	if ( '' !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
	}
	if ( '' !== $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'vfhc_seo_head', 9 );
