<?php
/**
 * Search/filter controls for the current locale Recipe archive.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$archive_url   = isset( $args['archive_url'] ) ? (string) $args['archive_url'] : '';
$region        = isset( $args['region'] ) ? (string) $args['region'] : '';
$recipe_search = isset( $args['search'] ) ? (string) $args['search'] : '';
$sort          = isset( $args['sort'] ) ? (string) $args['sort'] : 'newest';
$language      = vfh_lang();
$regions       = array(
	''        => array( vfh_text( 'recipe_archive_all_regions' ), 'vi' === $language ? 'Tất cả' : 'All regions' ),
	'north'   => array( vfh_text( 'recipe_archive_north' ), 'vi' === $language ? 'Bắc' : 'North' ),
	'central' => array( vfh_text( 'recipe_archive_central' ), 'vi' === $language ? 'Trung' : 'Central' ),
	'south'   => array( vfh_text( 'recipe_archive_south' ), 'vi' === $language ? 'Nam' : 'South' ),
);
?>
<form class="vfh-recipes-toolbar" action="<?php echo esc_url( $archive_url . '#recipes-list' ); ?>" method="get" role="search">
	<div class="vfh-recipes-toolbar__search-group">
		<div class="vfh-recipes-toolbar__search">
			<label class="screen-reader-text" for="vfh-recipe-search"><?php echo esc_html( vfh_text( 'recipe_archive_search_label' ) ); ?></label>
			<span class="vfh-recipes-toolbar__glass" aria-hidden="true">⌕</span>
			<input id="vfh-recipe-search" type="search" name="vfh_recipe_q" placeholder="<?php echo esc_attr( 'vi' === $language ? 'Tìm công thức…' : 'Find a recipe…' ); ?>" value="<?php echo esc_attr( $recipe_search ); ?>" maxlength="100">
		</div>
		<button type="submit" name="vfh_recipe_region" value="<?php echo esc_attr( $region ); ?>" class="vfh-recipes-toolbar__submit"><?php echo esc_html( 'vi' === $language ? 'Tìm món' : 'Search' ); ?></button>
	</div>
	<fieldset class="vfh-recipes-toolbar__region">
		<legend class="screen-reader-text"><?php echo esc_html( vfh_text( 'recipe_archive_filter_region' ) ); ?></legend>
		<?php foreach ( $regions as $option => $labels ) : ?>
			<button class="vfh-recipes-toolbar__region-button" type="submit" name="vfh_recipe_region" value="<?php echo esc_attr( $option ); ?>" aria-pressed="<?php echo esc_attr( $region === $option ? 'true' : 'false' ); ?>">
				<span class="vfh-recipes-toolbar__full"><?php echo esc_html( $labels[0] ); ?></span>
				<span class="vfh-recipes-toolbar__short"><?php echo esc_html( $labels[1] ); ?></span>
			</button>
		<?php endforeach; ?>
	</fieldset>
	<input type="hidden" name="vfh_recipe_sort" value="<?php echo esc_attr( 'relevance' === $sort || ( 'newest' === $sort && ! $recipe_search ) ? '' : $sort ); ?>">
	<?php if ( $recipe_search || $region || 'quickest' === $sort ) : ?>
		<a href="<?php echo esc_url( $archive_url ); ?>#recipes-list" class="vfh-recipes-toolbar__clear"><?php echo esc_html( vfh_text( 'recipe_archive_clear' ) ); ?></a>
	<?php endif; ?>
</form>
