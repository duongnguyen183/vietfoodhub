<?php
/**
 * Recipe archive with a persistent signature hero.
 * Manual Featured Recipe is separate from the read-only Hero composition.
 * Main WP query, 12-card pagination and GET filters remain unchanged.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$recipe_archive_page = max( 1, (int) get_query_var( 'paged', 1 ) );
$archive_url         = get_post_type_archive_link( 'vfh_recipe' );
$region              = isset( $_GET['vfh_recipe_region'] ) && is_string( $_GET['vfh_recipe_region'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only archive filters must remain shareable without a nonce.
	? sanitize_key( wp_unslash( $_GET['vfh_recipe_region'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only filter.
$region              = in_array( $region, array( 'north', 'central', 'south' ), true ) ? $region : '';
$recipe_search       = isset( $_GET['vfh_recipe_q'] ) && is_string( $_GET['vfh_recipe_q'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only search.
	? vfh_collection_search_text( sanitize_text_field( wp_unslash( $_GET['vfh_recipe_q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only filter.
$sort                = isset( $_GET['vfh_recipe_sort'] ) && is_string( $_GET['vfh_recipe_sort'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only sort.
	? sanitize_key( wp_unslash( $_GET['vfh_recipe_sort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only filter.
$sort                = in_array( $sort, array( 'newest', 'quickest' ), true ) ? $sort : ( $recipe_search ? 'relevance' : 'newest' );
$found               = isset( $GLOBALS['wp_query'] ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
// The signature Hero is independent of the current page, query and filters.
// The editorial Featured Recipe is optional and never changes this Hero.
$language         = vfh_lang();
$signature_dishes = vfh_recipe_signature_dishes( $language );
$featured_id      = ( 1 === $recipe_archive_page && '' === $recipe_search && '' === $region && 'newest' === $sort )
	? vfh_collection_featured_recipe( $language ) : 0;
$featured_image   = $featured_id
	? vfh_recipe_archive_image( $featured_id, 'vfh-recipes-pick__img', false, '(max-width:699px) 90vw, (max-width:1159px) 32vw, 420px' ) : null;
$toolbar_args     = array(
	'archive_url' => $archive_url,
	'search'      => $recipe_search,
	'region'      => $region,
	'sort'        => $sort,
);
?>
<main class="vfh-recipes" id="main-content">
	<section class="vfh-recipes-intro" aria-labelledby="vfh-recipes-title">
	<div class="container vfh-recipes-intro__inner">
		<div class="vfh-recipes-intro__copy">
		<span class="vfh-recipes-eyebrow"><?php echo esc_html( vfh_text( 'recipe_archive_kicker' ) ); ?></span>
		<h1 id="vfh-recipes-title"><?php echo esc_html( vfh_text( 'recipe_archive_title' ) ); ?> <em><?php echo esc_html( vfh_text( 'recipe_archive_accent' ) ); ?></em></h1>
		<p><?php echo esc_html( vfh_text( 'recipe_archive_intro' ) ); ?></p>
		</div>
		<div class="vfh-recipes-signature vfh-recipes-signature--count-<?php echo esc_attr( (string) count( $signature_dishes ) ); ?><?php echo esc_attr( $signature_dishes ? '' : ' vfh-recipes-signature--empty' ); ?>" aria-hidden="true">
		<?php foreach ( $signature_dishes as $signature ) : ?>
			<div class="vfh-recipes-signature__dish vfh-recipes-signature__dish--<?php echo esc_attr( $signature['key'] ); ?>">
			<?php echo $signature['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_get_attachment_image() in the read-only signature resolver. ?>
			</div>
		<?php endforeach; ?>
		<?php if ( ! $signature_dishes ) : ?>
			<span class="vfh-recipes-signature__empty-mark" aria-hidden="true">VIỆT NAM</span>
		<?php endif; ?>
		</div>
		<a class="vfh-recipes-intro__explore" href="#recipes-list">
		<?php echo esc_html( vfh_text( 'recipe_archive_browse_cta' ) ); ?> <span aria-hidden="true">↓</span>
		</a>
	</div>
	</section>

	<section class="vfh-recipes-catalog container" id="recipes-list" aria-labelledby="recipes-list-heading">
	<header class="vfh-recipes-catalog__heading">
		<div>
		<span class="vfh-recipes-eyebrow"><?php echo esc_html( vfh_text( 'all_recipes' ) ); ?></span>
		<?php if ( '' !== $recipe_search ) : ?>
			<h2 id="recipes-list-heading"><?php echo esc_html( sprintf( 'vi' === $language ? 'Kết quả cho “%s”' : 'Results for “%s”', $recipe_search ) ); ?></h2>
		<?php else : ?>
			<h2 id="recipes-list-heading"><?php echo esc_html( 'vi' === $language ? 'Chọn món' : 'Find something' ); ?> <em><?php echo esc_html( 'vi' === $language ? 'để nấu' : 'to cook' ); ?></em></h2>
		<?php endif; ?>
		</div>
		<p><?php echo esc_html( 'vi' === $language ? 'Khám phá công thức theo vùng miền và thời gian nấu.' : 'Explore recipes by region and cooking time.' ); ?></p>
	</header>

	<?php // One search/filter form; sorting has a separate native GET form preserving applied filters. ?>
	<?php get_template_part( 'template-parts/recipe-archive-toolbar', null, $toolbar_args ); ?>
	<div class="vfh-recipes-catalog__results-bar">
	<div class="vfh-recipes-catalog__count" aria-live="polite">
	<?php
		$recipe_page_size = 12;
		$first            = $found ? ( ( $recipe_archive_page - 1 ) * $recipe_page_size ) + 1 : 0;
		$last             = min( $found, $recipe_archive_page * $recipe_page_size );
		$collapsed_last   = min( $last, $first + 5 );
		$count_full       = 'vi' === $language
			? sprintf( 'Hiển thị %d–%d trên %d công thức', $first, $last, $found )
			: sprintf( 'Showing %d–%d of %d recipes', $first, $last, $found );
		$count_collapsed  = 'vi' === $language
			? sprintf( 'Hiển thị %d–%d trên %d công thức', $first, $collapsed_last, $found )
			: sprintf( 'Showing %d–%d of %d recipes', $first, $collapsed_last, $found );
	?>
		<span
			data-vfh-recipes-count-value
			data-full-label="<?php echo esc_attr( $count_full ); ?>"
			data-collapsed-label="<?php echo esc_attr( $count_collapsed ); ?>"><?php echo esc_html( $count_full ); ?></span>
	</div>
	<?php
	$sort_labels = array(
		'newest'   => 'vi' === $language ? 'Mới nhất' : 'Newest',
		'quickest' => 'vi' === $language ? 'Nấu nhanh nhất' : 'Quickest',
	);
	if ( $recipe_search ) {
		$sort_labels = array( 'relevance' => 'vi' === $language ? 'Liên quan nhất' : 'Most relevant' ) + $sort_labels;
	}
	?>
	<form
		class="vfh-recipes-sort"
		method="get"
		action="<?php echo esc_url( $archive_url . '#recipes-list' ); ?>"
		aria-label="<?php echo esc_attr( 'vi' === $language ? 'Sắp xếp công thức' : 'Sort recipes' ); ?>">
		<input type="hidden" name="vfh_recipe_q" value="<?php echo esc_attr( $recipe_search ); ?>">
		<input type="hidden" name="vfh_recipe_region" value="<?php echo esc_attr( $region ); ?>">
		<details class="vfh-recipes-sort__details">
			<summary><span class="screen-reader-text"><?php echo esc_html( 'vi' === $language ? 'Sắp xếp: ' : 'Sort by: ' ); ?></span><span class="vfh-recipes-sort__icon" aria-hidden="true">↕</span><span><?php echo esc_html( $sort_labels[ $sort ] ); ?></span><span class="vfh-recipes-sort__chevron" aria-hidden="true"></span></summary>
			<div class="vfh-recipes-sort__options">
				<?php foreach ( $sort_labels as $sort_key => $sort_label ) : ?>
					<button
						type="submit"
						name="vfh_recipe_sort"
						value="<?php echo esc_attr( 'relevance' === $sort_key || ( 'newest' === $sort_key && ! $recipe_search ) ? '' : $sort_key ); ?>"
						aria-pressed="<?php echo esc_attr( $sort_key === $sort ? 'true' : 'false' ); ?>"><?php echo esc_html( $sort_label ); ?></button>
				<?php endforeach; ?>
			</div>
		</details>
	</form>
	</div>
	<?php // Manually selected VI/EN Featured Recipe is separate from the always-on Hero. ?>
	<?php
	if ( $featured_id && $featured_image ) :
		list( $feature_main, $feature_sub ) = vfh_collection_recipe_names( $featured_id );
		?>
		<aside class="vfh-recipes-pick" aria-label="<?php echo esc_attr( vfh_text( 'recipe_archive_feature' ) ); ?>">
		<a
			class="vfh-recipes-pick__link"
			href="<?php echo esc_url( get_permalink( $featured_id ) ); ?>"
			aria-label="<?php echo esc_attr( vfh_text( 'recipe_archive_view' ) . ': ' . get_the_title( $featured_id ) ); ?>">
			<div class="vfh-recipes-pick__media vfh-recipes-media--<?php echo esc_attr( $featured_image['type'] ); ?>">
			<?php echo $featured_image['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the Theme image helper. ?>
			</div>
			<div class="vfh-recipes-pick__copy">
			<span class="vfh-recipes-pick__eyebrow"><?php echo esc_html( vfh_text( 'recipe_archive_feature' ) ); ?></span>
			<h3><?php echo esc_html( $feature_main ); ?></h3>
			<?php
			if ( $feature_sub ) :
				?>
				<p><?php echo esc_html( $feature_sub ); ?></p><?php endif; ?>
			<span class="vfh-recipes-pick__action"><?php echo esc_html( vfh_text( 'recipe_archive_view' ) ); ?></span>
			</div>
		</a>
		</aside>
	<?php endif; ?>
	<?php if ( have_posts() ) : ?>
		<div class="vfh-recipes-list" id="vfh-recipes-results" data-vfh-recipe-list>
		<?php
		while ( have_posts() ) :
			the_post();
			get_template_part( 'template-parts/recipe-archive-card' );
		endwhile;
		?>
		</div>
		<button
			class="vfh-recipes-more"
			type="button"
			data-vfh-recipe-more
			hidden
			aria-controls="vfh-recipes-results"
			aria-expanded="false"
			data-expand-label="<?php echo esc_attr( 'vi' === $language ? 'Xem thêm %d công thức' : 'Show %d more recipes' ); ?>"
			data-collapse-label="<?php echo esc_attr( 'vi' === $language ? 'Thu gọn danh sách' : 'Show fewer recipes' ); ?>"></button>
	<?php else : ?>
		<div class="vfh-recipes-empty" role="status"><p><?php echo esc_html( vfh_text( 'recipe_archive_no_results' ) ); ?></p><a href="<?php echo esc_url( $archive_url . '#recipes-list' ); ?>"><?php echo esc_html( vfh_text( 'recipe_archive_clear' ) ); ?></a></div>
	<?php endif; ?>
	<?php
	if ( 1 < (int) $GLOBALS['wp_query']->max_num_pages ) :
		$pagination_args = array();
		if ( $recipe_search ) {
			$pagination_args['vfh_recipe_q'] = $recipe_search;
		}
		if ( $region ) {
			$pagination_args['vfh_recipe_region'] = $region;
		}
		if ( in_array( $sort, array( 'quickest', 'newest' ), true ) && ( 'quickest' === $sort || $recipe_search ) ) {
			$pagination_args['vfh_recipe_sort'] = $sort;
		}
		?>
		<nav class="vfh-recipes-pagination" aria-label="<?php echo esc_attr( vfh_text( 'pagination' ) ); ?>">
		<?php
		// Pagination HTML is filtered through wp_kses_post() before output.
		echo wp_kses_post(
			paginate_links(
				array(
					'current'      => $recipe_archive_page,
					'total'        => (int) $GLOBALS['wp_query']->max_num_pages,
					'mid_size'     => 1,
					'prev_text'    => '‹ ' . esc_html( vfh_text( 'recipe_archive_previous' ) ),
					'next_text'    => esc_html( vfh_text( 'recipe_archive_next' ) ) . ' ›',
					'add_args'     => $pagination_args,
					'add_fragment' => '#recipes-list',
					'type'         => 'list',
				)
			)
		);
		?>
		</nav>
	<?php endif; ?>
	</section>
</main>
<?php get_footer(); ?>
