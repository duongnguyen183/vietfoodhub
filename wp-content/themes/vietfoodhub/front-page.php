<?php
/**
 * The only VietFoodHub homepage: Vietnam Flavor Atlas.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
get_template_part( 'template-parts/home/index' );
get_footer();
