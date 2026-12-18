<?php
/**
 * BotansFree theme bootstrap.
 *
 * The theme only draws things. Content types, settings, forms, payments
 * and integrations live in the «BotansFree Core» plugin, so the design
 * can be replaced without losing data or features.
 */

defined( 'ABSPATH' ) || exit;

define( 'BF_THEME_VERSION', '1.1.0' );
define( 'BF_THEME_DIR', get_template_directory() );
define( 'BF_THEME_URI', get_template_directory_uri() );

require BF_THEME_DIR . '/inc/helpers.php';
require BF_THEME_DIR . '/inc/icons.php';
require BF_THEME_DIR . '/inc/setup.php';
require BF_THEME_DIR . '/inc/assets.php';
require BF_THEME_DIR . '/inc/template-tags.php';
