<?php
/**
 * Home page.
 */

defined( 'ABSPATH' ) || exit;

get_header();

foreach ( array( 'hero', 'integrations', 'bots', 'advantages', 'process', 'reviews', 'faq', 'lead' ) as $section ) {
	/** Sections can be reordered or removed with this filter. */
	get_template_part( 'template-parts/home/' . $section );
}

get_footer();
