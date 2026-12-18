<?php
/**
 * Regular page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	bf_page_hero( get_the_title(), has_excerpt() ? get_the_excerpt() : '', array( get_the_title() ) );
	?>
	<section class="section section--flush">
		<div class="container container--narrow">
			<div class="prose reveal"><?php the_content(); ?></div>
			<?php wp_link_pages(); ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
