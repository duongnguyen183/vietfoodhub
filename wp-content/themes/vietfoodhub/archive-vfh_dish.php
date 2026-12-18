<?php
/**
 * VietFoodHub Dish archive — The Flavor Collection.
 *
 * A regional catalogue of published WordPress Dishes, not a fixed R2 list.
 * VI and EN posts are queried in their own language.
 * Homepage curation is independent from this archive.
 * Nothing in this template writes WordPress data.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$language   = vfh_lang();
$dictionary = array(
	'vi' => array(
		'eyebrow'             => 'KHÁM PHÁ ẨM THỰC VIỆT',
		'hero_first'          => 'Mỗi món ăn,',
		'hero_second'         => 'một câu chuyện.',
		'hero_intro'          => 'Khám phá những hương vị đặc trưng từ Bắc vào Nam, qua món ăn, vùng đất và những câu chuyện văn hóa.',
		'hero_scroll'         => 'Khám phá bộ sưu tập',
		'collection_kicker'   => 'KHÁM PHÁ THEO MIỀN',
		'collection_first'    => 'Khám phá',
		'collection_second'   => 'từng hương vị.',
		'collection_intro'    => 'Những hương vị đặc sắc từ Bắc vào Nam.',
		'search_label'        => 'Tìm món ăn',
		'search_placeholder'  => 'Tìm món ăn…',
		'search_button'       => 'Tìm món',
		'clear'               => 'Xóa bộ lọc',
		'no_results'          => 'Chưa có món nào phù hợp. Hãy thử từ khóa hoặc vùng miền khác.',
		'jump_label'          => 'Chuyển nhanh đến vùng miền',
		'jump_short'          => 'Đến miền:',
		'jump_mobile'         => 'Đến:',
		'filter_all'          => 'Tất cả',
		'filter_north'        => 'Miền Bắc',
		'filter_central'      => 'Miền Trung',
		'filter_south'        => 'Miền Nam',
		'region_north'        => 'Hương vị miền Bắc',
		'region_central'      => 'Hương vị miền Trung',
		'region_south'        => 'Hương vị miền Nam',
		'region_north_desc'   => 'Phở, bún chả và những món ăn đặc trưng của Hà Nội, Hải Phòng.',
		'region_central_desc' => 'Từ Huế, Hội An đến Nha Trang: món bún, cơm và các loại bánh đặc trưng.',
		'region_south_desc'   => 'Từ cơm tấm Sài Gòn đến những món mắm và bánh dân dã miền Tây.',
		'ready'               => 'Đọc câu chuyện',
		'pending'             => 'Đang biên tập',
		'more_title'          => 'Những câu chuyện khác',
		'more_intro'          => 'Các món ăn đã xuất bản ngoài bộ sưu tập Atlas.',
		'results_aria'        => 'Lọc món ăn theo vùng',
		'filter_caption'      => 'Vùng miền',
		'status'              => 'Đang hiển thị',
		'of'                  => 'trong',
		'dishes'              => 'món ăn',
	),
	'en' => array(
		'eyebrow'             => 'DISCOVER VIETNAMESE CUISINE',
		'hero_first'          => 'Every dish,',
		'hero_second'         => 'a story to tell.',
		'hero_intro'          => 'From the streets of the North to central kitchens and southern family tables — discover Vietnam through its flavors.',
		'hero_scroll'         => 'Explore the collection',
		'collection_kicker'   => 'BROWSE BY REGION',
		'collection_first'    => 'Find your',
		'collection_second'   => 'next flavor.',
		'collection_intro'    => 'Explore Vietnamese flavours from the North to the South.',
		'search_label'        => 'Search dishes',
		'search_placeholder'  => 'Find a dish…',
		'search_button'       => 'Search',
		'clear'               => 'Clear filters',
		'no_results'          => 'No dishes match these filters. Try another name or region.',
		'jump_label'          => 'Jump to a region',
		'jump_short'          => 'Jump to:',
		'jump_mobile'         => 'Jump:',
		'filter_all'          => 'All regions',
		'filter_north'        => 'The North',
		'filter_central'      => 'The Central',
		'filter_south'        => 'The South',
		'region_north'        => 'Taste of the North',
		'region_central'      => 'Taste of Central Vietnam',
		'region_south'        => 'Taste of the South',
		'region_north_desc'   => 'Phở, bún chả and regional favorites from Hanoi and Hải Phòng.',
		'region_central_desc' => 'Noodles, rice dishes and regional cakes from Huế to Hội An and Nha Trang.',
		'region_south_desc'   => 'From Saigon broken rice to Mekong fish broths and savory rice cakes.',
		'ready'               => 'Read the story',
		'pending'             => 'Story in progress',
		'more_title'          => 'More to discover',
		'more_intro'          => 'Published stories beyond the Atlas collection.',
		'results_aria'        => 'Filter dishes by region',
		'filter_caption'      => 'Region',
		'status'              => 'Showing',
		'of'                  => 'of',
		'dishes'              => 'dishes',
	),
);
$copy       = $dictionary[ $language ];

$region_short_labels = 'vi' === $language
	? array(
		'all'     => 'Tất cả',
		'north'   => 'Bắc',
		'central' => 'Trung',
		'south'   => 'Nam',
	)
	: array(
		'all'     => 'All regions',
		'north'   => 'North',
		'central' => 'Central',
		'south'   => 'South',
	);

// Server-side pagination keeps the Dish Library responsive as it grows.
// Use a filter-specific GET name: `vfh_region` is WordPress's taxonomy query var.
// Still accept legacy archive links after Core removes the taxonomy query var.
$selected_region = 'all';
if ( isset( $_GET['vfh_region_filter'] ) && is_string( $_GET['vfh_region_filter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only region filter.
	$selected_region = sanitize_key( wp_unslash( $_GET['vfh_region_filter'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive filter.
} elseif ( isset( $_GET['vfh_region'] ) && is_string( $_GET['vfh_region'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy read-only region filter.
	$selected_region = sanitize_key( wp_unslash( $_GET['vfh_region'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy read-only filter.
}
if ( ! in_array( $selected_region, array( 'all', 'north', 'central', 'south' ), true ) ) {
	$selected_region = 'all'; }
$dish_search       = isset( $_GET['vfh_dish_q'] ) && is_string( $_GET['vfh_dish_q'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only archive search.
	? vfh_collection_search_text( sanitize_text_field( wp_unslash( $_GET['vfh_dish_q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search.
$is_search_mode    = '' !== trim( $dish_search );
$search_entries    = array();
$groups            = array(
	'north'   => array(),
	'central' => array(),
	'south'   => array(),
);
$dish_archive_page = max( 1, (int) get_query_var( 'paged' ) );
$args              = array(
	'post_type'                     => 'vfh_dish',
	'post_status'                   => 'publish',
	'posts_per_page'                => 24,
	'paged'                         => $dish_archive_page,
	'orderby'                       => 'title',
	'order'                         => 'ASC',
	'suppress_filters'              => false,
	'lang'                          => $language,
	'vfh_dish_archive_valid_region' => $selected_region,
);
if ( $is_search_mode ) {
	$args['post__in'] = vfh_collection_search_ids( 'vfh_dish', $dish_search, $language );
	$args['orderby']  = 'post__in';
	unset( $args['order'] );
}
$library_query = new WP_Query( $args );
// A stale paginated URL (e.g. a narrower filter pasted on /page/3/)
// must not show an empty page while matching posts exist on earlier pages.
// The search form already submits to the archive base, resetting pagination.
if ( $dish_archive_page > 1 && $dish_archive_page > max( 1, (int) $library_query->max_num_pages ) ) {
	$redirect_args = array_filter(
		array(
			'vfh_region_filter' => 'all' === $selected_region ? '' : $selected_region,
			'vfh_dish_q'        => $dish_search,
		)
	);
	$redirect_url  = add_query_arg( $redirect_args, get_post_type_archive_link( 'vfh_dish' ) );
	wp_safe_redirect( $redirect_url . '#vfh-flavor-collection', 302 );
	exit;
}
$dish_archive_posts = $library_query->posts;
foreach ( (array) $dish_archive_posts as $dish_archive_post ) {
	if ( ! $dish_archive_post instanceof WP_Post ) {
		continue;
	}
	if ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $dish_archive_post->ID, 'slug' ) !== $language ) {
		continue;
	}
	$region = function_exists( 'vfhc_atlas_v2_region' ) ? vfhc_atlas_v2_region( $dish_archive_post->ID ) : '';
	if ( ! isset( $groups[ $region ] ) ) {
		continue;
	}
	$local_name = function_exists( 'vfh_dish_local_name' ) ? vfh_dish_local_name( $dish_archive_post->ID ) : get_the_title( $dish_archive_post );
	$place      = function_exists( 'get_field' ) ? get_field( 'vfh_dish_place', $dish_archive_post->ID ) : get_post_meta( $dish_archive_post->ID, 'vfh_dish_place', true );
	$entry      = array(
		'key'           => 'dish-' . $dish_archive_post->ID,
		'region'        => $region,
		'vi'            => $local_name,
		'en'            => get_the_title( $dish_archive_post ),
		'place'         => is_string( $place ) && trim( $place ) ? trim( $place ) : $copy[ 'filter_' . $region ],
		'display_title' => get_the_title( $dish_archive_post ),
		'id'            => (int) $dish_archive_post->ID,
		'url'           => get_permalink( $dish_archive_post ),
		'published'     => true,
	);
	if ( $is_search_mode ) {
		$search_entries[] = $entry; // Preserve global relevance order.
	} else {
		$groups[ $region ][] = $entry;
	}
}
$display_groups = $is_search_mode ? array( 'search' => $search_entries ) : $groups;
$page_count     = $is_search_mode ? count( $search_entries ) : array_sum( array_map( 'count', $groups ) );
$catalog_count  = (int) $library_query->found_posts;
$first_result   = $page_count && $catalog_count ? ( ( $dish_archive_page - 1 ) * 24 ) + 1 : 0;
$last_result    = $first_result ? min( $catalog_count, $first_result + $page_count - 1 ) : 0;
$status_text    = $is_search_mode
	? sprintf( 'vi' === $language ? 'Hiển thị %d–%d trong %d món · Xếp theo mức độ liên quan' : 'Showing %d–%d of %d dishes · Most relevant first', $first_result, $last_result, $catalog_count )
	: sprintf( '%s %d %s %d %s', $copy['status'], $page_count, $copy['of'], $catalog_count, $copy['dishes'] );
if ( ! $is_search_mode && 'all' === $selected_region && 1 === $dish_archive_page && $page_count === $catalog_count && $page_count > 0 ) {
	$status_text = sprintf( 'vi' === $language ? '%d món trong bộ sưu tập' : '%d dishes in the collection', $catalog_count );
}
$food_image = static function ( $entry, $extra_class = '', $eager = false ) {
	if ( ! empty( $entry['id'] ) && function_exists( 'vfh_dish_image_html' ) ) {
		return vfh_dish_image_html( $entry['id'], $extra_class, $eager );
	}
	return '';
};
// Hero is intentionally independent of the current search, filter and page.
$hero_entries = vfh_collection_dish_hero( $language );

// The central plate is the largest visual in the approved Hero composition.
$hero_priority = array_search( 'central', array_column( array_slice( $hero_entries, 0, 3 ), 'region' ), true );
if ( false === $hero_priority ) {
	$hero_priority = 0;
}

get_header();
?>
<main class="vfh-dishes" id="main-content" data-vfh-dishes>
	<section class="vfh-dishes-hero" aria-labelledby="vfh-dishes-title">
		<div class="vfh-dishes-hero__inner container">
			<div class="vfh-dishes-hero__copy">
				<span class="vfh-dishes-eyebrow"><span class="vfh-dishes-eyebrow__dash" aria-hidden="true"></span><?php echo esc_html( $copy['eyebrow'] ); ?></span>
				<h1 id="vfh-dishes-title"><span><?php echo esc_html( $copy['hero_first'] ); ?></span><em><?php echo esc_html( $copy['hero_second'] ); ?></em></h1>
				<p><?php echo esc_html( $copy['hero_intro'] ); ?></p>
				<a class="vfh-dishes-hero__button" href="#vfh-flavor-collection"><?php echo esc_html( $copy['hero_scroll'] ); ?><span aria-hidden="true">↓</span></a>
			</div>
			<?php if ( $hero_entries ) : ?>
			<div class="vfh-dishes-hero__visual" aria-hidden="true">
				<?php foreach ( array_slice( $hero_entries, 0, 3 ) as $i => $entry ) : ?>
				<div class="vfh-dishes-hero__plate vfh-dishes-hero__plate--<?php echo esc_attr( $entry['region'] ); ?>">
					<?php echo $food_image( $entry, 'vfh-dishes-hero__img', $hero_priority === $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme image helper. ?>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="vfh-dishes-collection" id="vfh-flavor-collection" aria-labelledby="vfh-collection-heading">
		<div class="container">
			<div class="vfh-dishes-collection__intro">
				<div>
					<span class="vfh-dishes-section-index"><?php echo esc_html( $copy['collection_kicker'] ); ?></span>
					<h2 id="vfh-collection-heading"><span><?php echo esc_html( $copy['collection_first'] ); ?></span><em><?php echo esc_html( $copy['collection_second'] ); ?></em></h2>
				</div>
				<p><?php echo esc_html( $copy['collection_intro'] ); ?></p>
			</div>
			<form
				class="vfh-dishes-toolbar"
				action="<?php echo esc_url( get_post_type_archive_link( 'vfh_dish' ) . '#vfh-flavor-collection' ); ?>"
				method="get"
				role="search">
				<div class="vfh-dishes-toolbar__search-wrap">
					<label class="screen-reader-text" for="vfh-dish-search"><?php echo esc_html( $copy['search_label'] ); ?></label>
					<div class="vfh-dishes-toolbar__search">
						<input
							type="search"
							id="vfh-dish-search"
							name="vfh_dish_q"
							value="<?php echo esc_attr( $dish_search ); ?>"
							placeholder="<?php echo esc_attr( $copy['search_placeholder'] ); ?>"
							maxlength="100">
						<button type="submit" name="vfh_region_filter" value="<?php echo esc_attr( $selected_region ); ?>"><?php echo esc_html( $copy['search_button'] ); ?></button>
					</div>
				</div>
				<div class="vfh-dishes-toolbar__filter">
					<fieldset class="vfh-dishes-toolbar__regions">
						<legend class="screen-reader-text"><?php echo esc_html( $copy['results_aria'] ); ?></legend>
						<?php foreach ( array( 'all', 'north', 'central', 'south' ) as $region_option ) : ?>
						<button
							class="vfh-dishes-toolbar__region"
							type="submit"
							name="vfh_region_filter"
							value="<?php echo esc_attr( $region_option ); ?>"
							aria-pressed="<?php echo esc_attr( $selected_region === $region_option ? 'true' : 'false' ); ?>">
							<?php if ( 'vi' === $language ) : ?>
							<span class="vfh-dishes-toolbar__region-full"><?php echo esc_html( $copy[ 'filter_' . $region_option ] ); ?></span>
							<span class="vfh-dishes-toolbar__region-short" aria-hidden="true"><?php echo esc_html( $region_short_labels[ $region_option ] ); ?></span>
							<?php else : ?>
								<?php echo esc_html( $region_short_labels[ $region_option ] ); ?>
							<?php endif; ?>
						</button>
						<?php endforeach; ?>
					</fieldset>
				</div>
				<?php
				if ( $dish_search || 'all' !== $selected_region ) :
					?>
					<a class="vfh-dishes-toolbar__clear" href="<?php echo esc_url( get_post_type_archive_link( 'vfh_dish' ) ); ?>#vfh-flavor-collection"><?php echo esc_html( $copy['clear'] ); ?></a><?php endif; ?>
			</form>
			<?php if ( 'all' === $selected_region && ! $dish_search ) : ?>
			<nav class="vfh-dishes-jump" aria-label="<?php echo esc_attr( $copy['jump_label'] ); ?>">
				<span class="vfh-dishes-jump__label" aria-hidden="true"><span class="vfh-dishes-jump__full"><?php echo esc_html( $copy['jump_short'] ); ?></span><span class="vfh-dishes-jump__short"><?php echo esc_html( $copy['jump_mobile'] ); ?></span></span>
				<?php
				foreach ( $groups as $jump_region => $jump_entries ) :
					if ( ! $jump_entries ) {
						continue;
					}
					?>
					<a href="#vfh-dishes-region-<?php echo esc_attr( $jump_region ); ?>" data-vfh-jump="<?php echo esc_attr( $jump_region ); ?>"><?php echo esc_html( $copy[ 'filter_' . $jump_region ] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php endif; ?>
			<p class="vfh-dishes-filter__status" data-vfh-filter-status aria-live="polite" aria-atomic="true"><?php echo esc_html( $status_text ); ?></p>

			<?php
			if ( 0 === $page_count ) :
				?>
				<div class="vfh-dishes-empty" role="status">
					<?php if ( $is_search_mode ) : ?>
					<p><strong><?php echo esc_html( sprintf( 'vi' === $language ? 'Không có kết quả cho “%s”' : 'No results for “%s”', $dish_search ) ); ?></strong></p>
					<?php endif; ?>
					<p><?php echo esc_html( $copy['no_results'] ); ?> <a href="<?php echo esc_url( get_post_type_archive_link( 'vfh_dish' ) . '#vfh-flavor-collection' ); ?>"><?php echo esc_html( $copy['clear'] ); ?></a></p>
				</div><?php endif; ?>
			<?php
			foreach ( $display_groups as $region_key => $entries ) :
				if ( ! $entries ) {
					continue;
				}
				?>
			<section
				class="vfh-dishes-region"
				data-vfh-region="<?php echo esc_attr( $region_key ); ?>"
				id="vfh-dishes-region-<?php echo esc_attr( $region_key ); ?>"
				aria-labelledby="vfh-region-heading-<?php echo esc_attr( $region_key ); ?>">
				<header class="vfh-dishes-region__header">
					<?php if ( $is_search_mode ) : ?>
					<div class="vfh-dishes-region__heading">
						<div class="vfh-dishes-region__meta"><span class="vfh-dishes-region__label"><?php echo esc_html( 'vi' === $language ? 'Kết quả tìm kiếm' : 'Search results' ); ?></span><span class="vfh-dishes-region__total"><?php echo esc_html( count( $entries ) . ' ' . $copy['dishes'] ); ?></span></div>
						<h3 id="vfh-region-heading-search"><?php echo esc_html( sprintf( 'vi' === $language ? 'Kết quả cho “%s”' : 'Results for “%s”', $dish_search ) ); ?></h3>
					</div>
					<?php else : ?>
					<div class="vfh-dishes-region__heading">
						<div class="vfh-dishes-region__meta">
							<span class="vfh-dishes-region__label"><?php echo esc_html( $copy[ 'filter_' . $region_key ] ); ?></span>
							<span class="vfh-dishes-region__total"><?php echo esc_html( count( $entries ) . ' ' . $copy['dishes'] ); ?></span>
						</div>
						<h3 id="vfh-region-heading-<?php echo esc_attr( $region_key ); ?>"><?php echo esc_html( $copy[ 'region_' . $region_key ] ); ?></h3>
						<p><?php echo esc_html( $copy[ 'region_' . $region_key . '_desc' ] ); ?></p>
					</div>
					<?php endif; ?>
				</header>
				<div
					class="vfh-dishes-grid"
					id="vfh-dishes-grid-<?php echo esc_attr( $region_key ); ?>"
					data-vfh-mobile-disclosure="<?php echo esc_attr( ! $is_search_mode && 'all' === $selected_region && 1 === $dish_archive_page && count( $entries ) > 4 ? 'true' : 'false' ); ?>">
				<?php
				foreach ( $entries as $index => $entry ) :
					$ready      = $entry['published'];
					$card_tag   = $ready ? 'a' : 'article';
					$card_class = $ready ? 'vfh-dishes-card is-published' : 'vfh-dishes-card is-pending';
					?>
					<<?php echo $card_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed whitelist of tag names. ?> class="<?php echo esc_attr( $card_class ); ?>"
					<?php
					if ( $ready ) :
						?>
						href="<?php echo esc_url( $entry['url'] ); ?>"<?php endif; ?>>
						<div class="vfh-dishes-card__art" aria-hidden="true">
							<?php echo $food_image( $entry, 'vfh-dishes-card__img' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped static theme asset. ?>
						</div>
						<div class="vfh-dishes-card__body">
							<span class="vfh-dishes-card__place"><?php echo esc_html( $entry['place'] ); ?></span>
							<?php list( $card_main, $card_sub ) = vfh_collection_dish_names( $entry['display_title'], $entry['vi'], $language ); ?>
							<h4><?php echo esc_html( $card_main ); ?></h4>
							<?php
							if ( $card_sub ) :
								?>
								<span class="vfh-dishes-card__original"><?php echo esc_html( $card_sub ); ?></span><?php endif; ?>
							<span class="vfh-dishes-card__action<?php echo esc_attr( $ready ? ' is-ready' : '' ); ?>"><?php echo esc_html( $ready ? $copy['ready'] : $copy['pending'] ); ?></span>
						</div>
					</<?php echo $card_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed whitelist. ?>>
				<?php endforeach; ?>
				</div>
				<?php if ( ! $is_search_mode && 'all' === $selected_region && 1 === $dish_archive_page && count( $entries ) > 4 ) : ?>
					<button
						class="vfh-dishes-region__more"
						type="button"
						data-vfh-region-more
						aria-expanded="false"
						aria-controls="vfh-dishes-grid-<?php echo esc_attr( $region_key ); ?>"
						hidden>
						<?php echo esc_html( sprintf( 'vi' === $language ? 'Xem thêm %d món' : 'Show %d more dishes', count( $entries ) - 4 ) ); ?>
						<span class="screen-reader-text"> — <?php echo esc_html( $copy[ 'filter_' . $region_key ] ); ?></span>
						<span aria-hidden="true">↓</span>
					</button>
				<?php endif; ?>
			</section>
			<?php endforeach; ?>
			<?php if ( $library_query->max_num_pages > 1 ) : ?>
			<nav class="vfh-dishes-pagination" aria-label="<?php echo esc_attr( 'vi' === $language ? 'Trang món ăn' : 'Dish pages' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'total'     => (int) $library_query->max_num_pages,
							'current'   => $dish_archive_page,
							'add_args'  => array_filter(
								array(
									'vfh_region_filter' => 'all' === $selected_region ? '' : $selected_region,
									'vfh_dish_q'        => $dish_search,
								)
							),
							'prev_text' => '<span aria-hidden="true">‹</span><span class="screen-reader-text">' . esc_html( 'vi' === $language ? 'Trang trước' : 'Previous page' ) . '</span>',
							'next_text' => '<span aria-hidden="true">›</span><span class="screen-reader-text">' . esc_html( 'vi' === $language ? 'Trang sau' : 'Next page' ) . '</span>',
						)
					)
				);
				?>
			</nav>
			<?php endif; ?>
		</div>
	</section>

</main>
<?php get_footer(); ?>
