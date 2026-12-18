<?php
/**
 * Load the VietFoodHub theme modules.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/setup.php';
require_once __DIR__ . '/includes/enqueue.php';

require_once get_template_directory() . '/includes/content-copy.php';
require_once get_template_directory() . '/includes/recipe-editorial.php';
require_once get_template_directory() . '/includes/media-resolver.php';
require_once get_template_directory() . '/includes/recipe-archive.php';
require_once get_template_directory() . '/includes/collection-ui.php';

require_once __DIR__ . '/includes/localization.php';
require_once __DIR__ . '/includes/template-helpers.php';

require_once get_template_directory() . '/includes/atlas-home.php';
require_once get_template_directory() . '/includes/dish-editorial.php';
